<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Category;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryInUseException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryOrderException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryOrderReason;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleReason;
use Hryvinskyi\CookieConsent\Model\Category\CategoryEditing;
use Hryvinskyi\CookieConsent\Model\Category\CategoryRules;
use Hryvinskyi\CookieConsent\Model\Category\CodeFromName;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Category\Fake\EditableCategoriesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Fake\RuleCountsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\CategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\TrackerCountsFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The editor's changes: a new category gets a code from its name and goes last, offered; default texts typed as their
 * phrase stay the phrase; the essential category is neither switched off nor deleted; an order names every category
 * once with the essential one first and stores only what moved; a category trackers or rules name is not deleted
 */
class CategoryEditingTest extends TestCase
{
    /**
     * @var EditableCategoriesFake
     */
    private EditableCategoriesFake $categories;

    protected function setUp(): void
    {
        $this->categories = new EditableCategoriesFake([
            CategoryFake::shipped('necessary', true),
            CategoryFake::shipped('preferences', false, 10),
            CategoryFake::shipped('statistics', false, 20),
            CategoryFake::shipped('marketing', false, 30),
        ]);
    }

    public function testAddDerivesTheCodeAndPlacesTheCategoryLastAndOffered(): void
    {
        $added = $this->editing()->add('  Marketing ', ' Ads we show. ');

        self::assertSame('marketing_2', $added->getCode());
        self::assertSame(40, $added->getSortOrder());
        self::assertTrue($added->isActive());
        self::assertFalse($added->isEssential());
        self::assertSame(['Marketing', 'Ads we show.'], $this->textOf($added, 0));
        self::assertCount(1, $this->categories->saved);
    }

    public function testAddNeverPlacesACategoryPastTheHighestSortOrder(): void
    {
        $this->categories = new EditableCategoriesFake([
            CategoryFake::shipped('necessary', true),
            CategoryFake::shipped('last', false, CategoryRules::MAX_SORT_ORDER - 3),
        ]);

        self::assertSame(CategoryRules::MAX_SORT_ORDER, $this->editing()->add('Partners', '')->getSortOrder());
    }

    public function testAddRefusesAnEmptyName(): void
    {
        $this->assertRefused(CategoryRuleReason::NameRequired, fn () => $this->editing()->add('   ', 'A description'));
        self::assertSame([], $this->categories->saved);
    }

    public function testDefaultTextsTypedAsThePhraseStayThePhrase(): void
    {
        $saved = $this->editing()->setTexts('statistics', 0, 'Statistics', 'How visitors use the shop.');

        self::assertSame(['', 'How visitors use the shop.'], $this->textOf($saved, 0));
    }

    public function testDefaultTextsTypedAsBothPhrasesAreRemoved(): void
    {
        $this->editing()->setTexts('statistics', 0, 'Own name', '');

        $saved = $this->editing()->setTexts('statistics', 0, 'Statistics', 'Statistics description');

        self::assertNull($saved->getText(0));
    }

    public function testTheDefaultNameIsRequired(): void
    {
        $this->assertRefused(
            CategoryRuleReason::NameRequired,
            fn () => $this->editing()->setTexts('statistics', 0, ' ', 'A description')
        );
    }

    public function testAStoreViewKeepsWhatItTypesAndEmptyFieldsRemoveItsText(): void
    {
        $saved = $this->editing()->setTexts('statistics', 2, 'Statistik', '');
        self::assertSame(['Statistik', ''], $this->textOf($saved, 2));

        $cleared = $this->editing()->setTexts('statistics', 2, '', ' ');
        self::assertNull($cleared->getText(2));
    }

    public function testSetOfferedStoresTheChangeAndSkipsANoOp(): void
    {
        $off = $this->editing()->setOffered('marketing', false);
        self::assertFalse($off->isActive());
        self::assertCount(1, $this->categories->saved);

        $this->editing()->setOffered('marketing', false);
        self::assertCount(1, $this->categories->saved);
    }

    public function testTheEssentialCategoryIsNotSwitchedOff(): void
    {
        $this->assertRefused(
            CategoryRuleReason::EssentialInactive,
            fn () => $this->editing()->setOffered('necessary', false)
        );
        self::assertSame([], $this->categories->saved);
    }

    public function testReorderStoresOnlyTheCategoriesThatMovedInOneBatch(): void
    {
        $list = $this->editing()->reorder(['necessary', 'marketing', 'preferences', 'statistics']);

        self::assertSame([['marketing', 'preferences', 'statistics']], $this->categories->batches);
        self::assertSame(
            ['necessary' => 0, 'marketing' => 10, 'preferences' => 20, 'statistics' => 30],
            array_combine(
                array_map(static fn ($category): string => $category->getCode(), $list),
                array_map(static fn ($category): int => $category->getSortOrder(), $list)
            )
        );
    }

    public function testReorderToTheSameOrderStoresNothing(): void
    {
        $list = $this->editing()->reorder(['necessary', 'preferences', 'statistics', 'marketing']);

        self::assertSame([], $this->categories->batches);
        self::assertCount(4, $list);
    }

    /**
     * @return array<string, array{0: list<string>, 1: CategoryOrderReason}>
     */
    public static function badOrders(): array
    {
        return [
            'a code twice' => [['necessary', 'marketing', 'marketing', 'statistics'], CategoryOrderReason::Duplicate],
            'an unknown code' => [['necessary', 'preferences', 'statistics', 'partners'], CategoryOrderReason::Unknown],
            'a category left out' => [['necessary', 'preferences', 'statistics'], CategoryOrderReason::Missing],
            'essential not first' => [
                ['preferences', 'necessary', 'statistics', 'marketing'],
                CategoryOrderReason::EssentialNotFirst,
            ],
            'nothing' => [[], CategoryOrderReason::Missing],
        ];
    }

    /**
     * @param list<string> $codes
     */
    #[DataProvider('badOrders')]
    public function testReorderRefusesAnOrderThatIsNotWhole(array $codes, CategoryOrderReason $reason): void
    {
        try {
            $this->editing()->reorder($codes);
            self::fail('The order was taken.');
        } catch (CategoryOrderException $refusal) {
            self::assertSame($reason, $refusal->getReason());
        }
        self::assertSame([], $this->categories->batches);
    }

    public function testDeleteRemovesACategoryNothingNames(): void
    {
        $this->editing()->delete('preferences');

        self::assertSame(['preferences'], $this->categories->deleted);
    }

    public function testTheEssentialCategoryIsNotDeleted(): void
    {
        $this->assertRefused(CategoryRuleReason::EssentialDeleted, fn () => $this->editing()->delete('necessary'));
        self::assertSame([], $this->categories->deleted);
    }

    /**
     * @return array<string, array{0: array<string, int>, 1: array<string, int>}>
     */
    public static function namers(): array
    {
        return [
            'trackers' => [['marketing' => 4], []],
            'rules' => [[], ['marketing' => 2]],
            'both' => [['marketing' => 4, 'statistics' => 6], ['marketing' => 2]],
        ];
    }

    /**
     * @param array<string, int> $trackers
     * @param array<string, int> $rules
     */
    #[DataProvider('namers')]
    public function testDeleteIsRefusedWithBothCountsWhileTrackersOrRulesNameTheCategory(
        array $trackers,
        array $rules
    ): void {
        try {
            $this->editing($trackers, $rules)->delete('marketing');
            self::fail('The category was deleted.');
        } catch (CategoryInUseException $refusal) {
            self::assertSame(CategoryRuleReason::InUse, $refusal->getReason());
            self::assertSame($trackers['marketing'] ?? 0, $refusal->getTrackerCount());
            self::assertSame($rules['marketing'] ?? 0, $refusal->getRuleCount());
        }
        self::assertSame([], $this->categories->deleted);
    }

    /**
     * @return array{0: string, 1: string} the typed name and description
     */
    private function textOf(CategoryInterface $category, int $storeId): array
    {
        $text = $category->getText($storeId);
        self::assertNotNull($text);

        return [$text->getName(), $text->getDescription()];
    }

    private function assertRefused(CategoryRuleReason $reason, callable $write): void
    {
        try {
            $write();
            self::fail('The write was taken.');
        } catch (CategoryRuleException $refusal) {
            self::assertSame($reason, $refusal->getReason());
        }
    }

    /**
     * @param array<string, int> $trackers
     * @param array<string, int> $rules
     */
    private function editing(array $trackers = [], array $rules = []): CategoryEditing
    {
        return new CategoryEditing(
            $this->categories,
            new CategoryFactoryFake(),
            $this->categories,
            new CodeFromName(new CategoryCodeGrammar()),
            new TrackerCountsFake($trackers),
            new RuleCountsFake($rules)
        );
    }
}
