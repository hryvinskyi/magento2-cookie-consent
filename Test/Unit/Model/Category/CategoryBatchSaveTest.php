<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Category;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryBatchException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleReason;
use Hryvinskyi\CookieConsent\Model\Category\CategoryBatchSave;
use Hryvinskyi\CookieConsent\Model\Category\CategoryRules;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Category\Fake\CategoryLockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Category\Fake\CategoryWriterFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Category\Fake\StoreIdsFake;
use Magento\Framework\Exception\CouldNotSaveException;
use PHPUnit\Framework\TestCase;

/**
 * A save of several categories is judged by the state it leaves, raises the revision at most once with the cause
 * the change deserves, and writes nothing when any category is refused
 */
class CategoryBatchSaveTest extends TestCase
{
    /**
     * @var CategoryWriterFake
     */
    private CategoryWriterFake $writer;

    protected function setUp(): void
    {
        $this->writer = new CategoryWriterFake();
    }

    public function testOneDeactivationRaisesWithItsOwnCauseAndCode(): void
    {
        $this->batch($this->shop())->saveAll([$this->sent('statistics', 2, false)]);

        self::assertSame([['statistics']], $this->writer->saved);
        self::assertSame(
            [['cause' => RevisionCause::CategoryDeactivated, 'detail' => 'statistics']],
            $this->writer->raises
        );
        self::assertSame(1, $this->writer->announced);
    }

    public function testOneNewActiveCategoryRaisesAsAnAddition(): void
    {
        $this->batch($this->shop())->saveAll([$this->sent('own', null)]);

        self::assertSame([['cause' => RevisionCause::CategoryAdded, 'detail' => 'own']], $this->writer->raises);
    }

    public function testTwoChangesRaiseOnceWithBothCodesSorted(): void
    {
        $this->batch($this->shop())->saveAll([
            $this->sent('statistics', 2, false),
            $this->sent('marketing', 3, false),
            $this->sent('necessary', 1, true, true)->setText(0, 'Needed', 'Always on'),
        ]);

        self::assertSame([['statistics', 'marketing', 'necessary']], $this->writer->saved);
        self::assertSame(
            [['cause' => RevisionCause::CategoriesChanged, 'detail' => 'marketing,statistics']],
            $this->writer->raises
        );
        self::assertSame(1, $this->writer->announced);
    }

    public function testANewCategoryAndAnActivationRaiseOnceTogether(): void
    {
        $this->batch($this->shop())->saveAll([$this->sent('preferences', 4), $this->sent('own', null)]);

        self::assertSame(
            [['cause' => RevisionCause::CategoriesChanged, 'detail' => 'own,preferences']],
            $this->writer->raises
        );
    }

    public function testALongListOfCodesIsCutAtTheLastCodeThatFits(): void
    {
        $stored = [];
        $sent = [];
        for ($index = 30; $index >= 1; --$index) {
            $code = sprintf('category_%011d', $index);
            $stored[] = $this->stored($code, $index);
            $sent[] = $this->sent($code, $index, false);
        }
        $expected = [];
        for ($index = 1; $index <= 12; ++$index) {
            $expected[] = sprintf('category_%011d', $index);
        }

        $this->batch($stored)->saveAll($sent);

        self::assertCount(1, $this->writer->raises);
        self::assertSame(RevisionCause::CategoriesChanged, $this->writer->raises[0]['cause']);
        self::assertSame(implode(',', $expected), $this->writer->raises[0]['detail']);
        self::assertSame(251, strlen($this->writer->raises[0]['detail']));
    }

    public function testAReorderAndATextEditRaiseNothing(): void
    {
        $this->batch($this->shop())->saveAll([
            $this->sent('marketing', 3)->setSortOrder(10),
            $this->sent('statistics', 2)->setSortOrder(20)->setText(0, 'Stats', 'How the store is used'),
            $this->sent('preferences', 4, false)->setSortOrder(30),
        ]);

        self::assertSame([['marketing', 'statistics', 'preferences']], $this->writer->saved);
        self::assertSame([], $this->writer->raises);
        self::assertSame(1, $this->writer->announced);
    }

    public function testTheSameBatchAgainstWhatItAlreadyStoredRaisesNothing(): void
    {
        $stored = [
            $this->stored('necessary', 1, true, true),
            $this->stored('statistics', 2, false),
            $this->stored('marketing', 3, false),
            $this->stored('preferences', 4, false),
        ];

        $this->batch($stored)->saveAll([$this->sent('statistics', 2, false), $this->sent('marketing', 3, false)]);

        self::assertSame([], $this->writer->raises);
    }

    public function testOneRefusedCategoryRefusesTheBatchNamingItsCodeAndWritesNothing(): void
    {
        try {
            $this->batch($this->shop())->saveAll([
                $this->sent('statistics', 2, false),
                $this->sent('necessary', 1, false, true),
            ]);
            self::fail('The essential category was deactivated.');
        } catch (CategoryBatchException $exception) {
            self::assertSame('necessary', $exception->getCategoryCode());
            self::assertSame(CategoryRuleReason::EssentialInactive, $exception->getReason());
        }

        self::assertSame([], $this->writer->saved);
        self::assertSame([], $this->writer->raises);
        self::assertSame(1, $this->writer->rolledBack);
        self::assertSame(0, $this->writer->announced);
    }

    public function testTheFirstRefusedCategoryInTheOrderGivenIsTheOneNamed(): void
    {
        try {
            $this->batch($this->shop())->saveAll([
                $this->sent('statistics', 2)->setSortOrder(10000),
                $this->sent('necessary', 1, false, true),
            ]);
            self::fail('The batch was not refused.');
        } catch (CategoryBatchException $exception) {
            self::assertSame('statistics', $exception->getCategoryCode());
            self::assertSame(CategoryRuleReason::SortOrder, $exception->getReason());
        }
    }

    public function testTheRulesSeeTheActiveCountTheBatchLeaves(): void
    {
        $stored = $this->activeShop(32);
        $stored[] = $this->stored('spare', 99, false);

        $this->batch($stored)->saveAll([$this->sent('spare', 99), $this->sent('extra_2', 2, false)]);

        self::assertSame([['spare', 'extra_2']], $this->writer->saved);
        self::assertSame(
            [['cause' => RevisionCause::CategoriesChanged, 'detail' => 'extra_2,spare']],
            $this->writer->raises
        );
    }

    public function testABatchThatEndsAboveTheActiveLimitIsRefused(): void
    {
        $this->assertRefused(
            'own',
            CategoryRuleReason::TooManyActive,
            $this->activeShop(32),
            [$this->sent('own', null), $this->sent('extra_2', 2)->setSortOrder(5)]
        );
    }

    public function testANewCategoryWithAStoredCodeIsRefusedAsTaken(): void
    {
        $this->assertRefused(
            'statistics',
            CategoryRuleReason::CodeTaken,
            $this->shop(),
            [$this->sent('statistics', null)]
        );
    }

    public function testACodeGivenTwiceIsRefusedBeforeAnythingIsRead(): void
    {
        $lock = new CategoryLockFake($this->shop());

        try {
            $this->batch($lock)->saveAll([$this->sent('own', null), $this->sent('own', null)]);
            self::fail('A code given twice was accepted.');
        } catch (CategoryBatchException $exception) {
            self::assertSame('own', $exception->getCategoryCode());
            self::assertSame(CategoryRuleReason::CodeTaken, $exception->getReason());
        }

        self::assertSame(0, $lock->locks);
        self::assertSame(0, $this->writer->rolledBack);
    }

    public function testACategoryThatIsNoLongerStoredCannotBeSaved(): void
    {
        $this->expectException(CouldNotSaveException::class);

        try {
            $this->batch($this->shop())->saveAll([$this->sent('gone', 77)]);
        } finally {
            self::assertSame(1, $this->writer->rolledBack);
        }
    }

    public function testAnEmptyBatchWritesNothingAndListsTheStoredCategories(): void
    {
        $listed = [$this->stored('necessary', 1, true, true)];
        $lock = new CategoryLockFake($this->shop());

        $result = $this->batch($lock, $listed)->saveAll([]);

        self::assertSame($listed, $result);
        self::assertSame(0, $lock->locks);
        self::assertSame([], $this->writer->saved);
    }

    public function testTheResultIsTheStoredListReadAgain(): void
    {
        $listed = [$this->stored('necessary', 1, true, true), $this->stored('statistics', 2, false)];

        self::assertSame($listed, $this->batch($this->shop(), $listed)->saveAll([$this->sent('statistics', 2, false)]));
    }

    /**
     * @param list<CategoryFake> $stored
     * @param list<CategoryInterface> $categories
     */
    private function assertRefused(string $code, CategoryRuleReason $reason, array $stored, array $categories): void
    {
        try {
            $this->batch($stored)->saveAll($categories);
            self::fail('The batch was not refused.');
        } catch (CategoryBatchException $exception) {
            self::assertSame($code, $exception->getCategoryCode());
            self::assertSame($reason, $exception->getReason());
        }
        self::assertSame([], $this->writer->saved);
    }

    /**
     * The shipped categories: necessary, statistics and marketing active, preferences not
     *
     * @return list<CategoryFake>
     */
    private function shop(): array
    {
        return [
            $this->stored('necessary', 1, true, true),
            $this->stored('statistics', 2),
            $this->stored('marketing', 3),
            $this->stored('preferences', 4, false),
        ];
    }

    /**
     * The essential category and enough others to have this many active, with ids from 1
     *
     * @return list<CategoryFake>
     */
    private function activeShop(int $active): array
    {
        $stored = [$this->stored('necessary', 1, true, true)];
        for ($id = 2; $id <= $active; ++$id) {
            $stored[] = $this->stored('extra_' . $id, $id);
        }

        return $stored;
    }

    private function stored(string $code, int $id, bool $active = true, bool $essential = false): CategoryFake
    {
        return new CategoryFake($code, $essential, $active, $id, ucfirst($code), ucfirst($code) . ' description', $id);
    }

    /**
     * A category as the caller sends it: a separate object from the stored row, with a new one's default text
     */
    private function sent(string $code, ?int $id, bool $active = true, bool $essential = false): CategoryFake
    {
        if ($id !== null) {
            return $this->stored($code, $id, $active, $essential);
        }

        return (new CategoryFake($code, false, $active))->setText(0, ucfirst($code), ucfirst($code) . ' description');
    }

    /**
     * @param list<CategoryFake>|CategoryLockFake $stored
     * @param list<CategoryInterface> $listed what the repository lists after the save
     */
    private function batch(array|CategoryLockFake $stored, array $listed = []): CategoryBatchSave
    {
        return new CategoryBatchSave(
            $this->writer,
            $stored instanceof CategoryLockFake ? $stored : new CategoryLockFake($stored),
            new CategoryRules(new CategoryCodeGrammar()),
            new StoreIdsFake(),
            new CategoryRepositoryFake($listed)
        );
    }
}
