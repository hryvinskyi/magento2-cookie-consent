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
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleReason;
use Hryvinskyi\CookieConsent\Model\Category\CategoryRules;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryUsageFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every reason a save or a delete is refused for, which reason wins when two rules are broken at once, and which
 * writes raise the policy revision
 */
class CategoryRulesTest extends TestCase
{
    private const STORES = [0, 1, 2];

    #[DataProvider('validSaves')]
    public function testAValidSaveIsAllowed(
        CategoryFake $category,
        ?CategoryFake $stored,
        int $otherActive
    ): void {
        self::assertNull($this->saveReason($category, $stored, false, $otherActive));
    }

    /**
     * @return array<string, array{0: CategoryFake, 1: CategoryFake|null, 2: int}>
     */
    public static function validSaves(): array
    {
        return [
            'a merchant category with a default text' => [self::own(), null, 3],
            'a shipped category without any text' => [
                CategoryFake::shipped('statistics'),
                self::stored('statistics'),
                3,
            ],
            'a store text with only a name' => [
                self::own()->setText(1, 'Mine', ''),
                null,
                3,
            ],
            'a phrase category whose default text has only a name' => [
                CategoryFake::shipped('statistics')->setText(0, 'Stats', ''),
                self::stored('statistics'),
                3,
            ],
            'a name of exactly 100 characters, surrounded by spaces' => [
                self::own(name: '  ' . str_repeat('n', 100) . "\t"),
                null,
                3,
            ],
            'a name of 100 multibyte characters' => [self::own(name: str_repeat('ü', 100)), null, 3],
            'a description of exactly 1000 characters' => [self::own(description: str_repeat('d', 1000)), null, 3],
            'a description with line feeds' => [self::own(description: "First line.\nSecond line."), null, 3],
            'sort order 0' => [self::own()->setSortOrder(0), null, 3],
            'sort order 9999' => [self::own()->setSortOrder(9999), null, 3],
            'the 32nd active category' => [self::own(), null, 31],
            'an inactive category beyond 32' => [self::own()->setActive(false), null, 40],
            'the essential category, active' => [
                CategoryFake::shipped('necessary', true),
                self::stored('necessary', true),
                3,
            ],
        ];
    }

    #[DataProvider('refusedSaves')]
    public function testASaveIsRefusedForItsReason(
        CategoryRuleReason $reason,
        CategoryFake $category,
        ?CategoryFake $stored,
        bool $codeTaken,
        int $otherActive
    ): void {
        self::assertSame($reason, $this->saveReason($category, $stored, $codeTaken, $otherActive));
    }

    /**
     * @return array<string, array{0: CategoryRuleReason, 1: CategoryFake, 2: CategoryFake|null, 3: bool, 4: int}>
     */
    public static function refusedSaves(): array
    {
        return [
            'a code outside the grammar' => [CategoryRuleReason::CodeInvalid, self::own('Own'), null, false, 3],
            'a code with a trailing line feed' => [CategoryRuleReason::CodeInvalid, self::own("own\n"), null, false, 3],
            'a new essential category' => [
                CategoryRuleReason::EssentialNew,
                self::own()->essentialFlag(true),
                null,
                false,
                3,
            ],
            'a code that is taken' => [CategoryRuleReason::CodeTaken, self::own(), null, true, 3],
            'a changed code' => [
                CategoryRuleReason::CodeChanged,
                self::shippedAs('statistics', 'stats'),
                self::stored('statistics'),
                false,
                3,
            ],
            'a changed essential flag' => [
                CategoryRuleReason::EssentialChanged,
                CategoryFake::shipped('statistics', true),
                self::stored('statistics'),
                false,
                3,
            ],
            'the essential category made inactive' => [
                CategoryRuleReason::EssentialInactive,
                CategoryFake::shipped('necessary', true)->setActive(false),
                self::stored('necessary', true),
                false,
                3,
            ],
            'a text for a store that does not exist' => [
                CategoryRuleReason::TextStore,
                self::own()->setText(7, 'Mine', ''),
                null,
                false,
                3,
            ],
            'a name of 101 characters' => [
                CategoryRuleReason::NameInvalid,
                self::own(name: str_repeat('n', 101)),
                null,
                false,
                3,
            ],
            'a name with a tab inside' => [
                CategoryRuleReason::NameInvalid,
                self::own(name: "Own\tname"),
                null,
                false,
                3,
            ],
            'a name with a line feed inside' => [
                CategoryRuleReason::NameInvalid,
                self::own(name: "Own\nname"),
                null,
                false,
                3,
            ],
            'a name with a C1 control character' => [
                CategoryRuleReason::NameInvalid,
                self::own(name: "Own\u{0085}name"),
                null,
                false,
                3,
            ],
            'a name that is not UTF-8' => [CategoryRuleReason::NameInvalid, self::own(name: "Own\xFF"), null, false, 3],
            'a description of 1001 characters' => [
                CategoryRuleReason::DescriptionInvalid,
                self::own(description: str_repeat('d', 1001)),
                null,
                false,
                3,
            ],
            'a description with a carriage return' => [
                CategoryRuleReason::DescriptionInvalid,
                self::own(description: "First line.\r\nSecond line."),
                null,
                false,
                3,
            ],
            'a description with a delete character' => [
                CategoryRuleReason::DescriptionInvalid,
                self::own(description: "Own\x7Fdescription"),
                null,
                false,
                3,
            ],
            'no default text and no name phrase' => [
                CategoryRuleReason::NameRequired,
                (new CategoryFake('own'))->setText(1, 'Mine', 'My description'),
                null,
                false,
                3,
            ],
            'a default text without a name and no name phrase' => [
                CategoryRuleReason::NameRequired,
                self::own(name: '   '),
                null,
                false,
                3,
            ],
            'a default text without a description and no description phrase' => [
                CategoryRuleReason::DescriptionRequired,
                self::own(description: ''),
                null,
                false,
                3,
            ],
            'sort order below 0' => [CategoryRuleReason::SortOrder, self::own()->setSortOrder(-1), null, false, 3],
            'sort order above 9999' => [
                CategoryRuleReason::SortOrder,
                self::own()->setSortOrder(10000),
                null,
                false,
                3,
            ],
            'a 33rd active category' => [CategoryRuleReason::TooManyActive, self::own(), null, false, 32],
            'activating a 33rd category' => [
                CategoryRuleReason::TooManyActive,
                CategoryFake::shipped('statistics'),
                self::stored('statistics')->setActive(false),
                false,
                32,
            ],
        ];
    }

    #[DataProvider('twoBrokenRules')]
    public function testTheEarlierRuleIsTheReasonWhenTwoAreBroken(
        CategoryRuleReason $reason,
        CategoryFake $category,
        ?CategoryFake $stored,
        bool $codeTaken,
        int $otherActive
    ): void {
        self::assertSame($reason, $this->saveReason($category, $stored, $codeTaken, $otherActive));
    }

    /**
     * @return array<string, array{0: CategoryRuleReason, 1: CategoryFake, 2: CategoryFake|null, 3: bool, 4: int}>
     */
    public static function twoBrokenRules(): array
    {
        return [
            'code invalid before essential new' => [
                CategoryRuleReason::CodeInvalid,
                self::own('Own')->essentialFlag(true),
                null,
                false,
                3,
            ],
            'essential new before code taken' => [
                CategoryRuleReason::EssentialNew,
                self::own()->essentialFlag(true),
                null,
                true,
                3,
            ],
            'code taken before text store' => [
                CategoryRuleReason::CodeTaken,
                self::own()->setText(7, 'Mine', ''),
                null,
                true,
                3,
            ],
            'code changed before essential changed' => [
                CategoryRuleReason::CodeChanged,
                self::shippedAs('statistics', 'stats')->essentialFlag(true),
                self::stored('statistics'),
                false,
                3,
            ],
            'essential changed before essential inactive' => [
                CategoryRuleReason::EssentialChanged,
                CategoryFake::shipped('statistics', true)->setActive(false),
                self::stored('statistics'),
                false,
                3,
            ],
            'essential inactive before text store' => [
                CategoryRuleReason::EssentialInactive,
                CategoryFake::shipped('necessary', true)->setActive(false)->setText(7, 'Mine', ''),
                self::stored('necessary', true),
                false,
                3,
            ],
            'text store before name invalid' => [
                CategoryRuleReason::TextStore,
                self::own()->setText(7, str_repeat('n', 101), ''),
                null,
                false,
                3,
            ],
            'name invalid before description invalid' => [
                CategoryRuleReason::NameInvalid,
                self::own(name: str_repeat('n', 101), description: str_repeat('d', 1001)),
                null,
                false,
                3,
            ],
            'texts are judged in store-id order' => [
                CategoryRuleReason::DescriptionInvalid,
                self::own()->setText(2, str_repeat('n', 101), '')->setText(1, '', str_repeat('d', 1001)),
                null,
                false,
                3,
            ],
            'description invalid before name required' => [
                CategoryRuleReason::DescriptionInvalid,
                (new CategoryFake('own'))->setText(1, 'Mine', str_repeat('d', 1001)),
                null,
                false,
                3,
            ],
            'name required before description required' => [
                CategoryRuleReason::NameRequired,
                new CategoryFake('own'),
                null,
                false,
                3,
            ],
            'description required before sort order' => [
                CategoryRuleReason::DescriptionRequired,
                self::own(description: '')->setSortOrder(10000),
                null,
                false,
                3,
            ],
            'sort order before too many active' => [
                CategoryRuleReason::SortOrder,
                self::own()->setSortOrder(10000),
                null,
                false,
                32,
            ],
        ];
    }

    public function testACategoryNothingUsesMayBeDeleted(): void
    {
        $usage = new CategoryUsageFake(['marketing']);

        $this->rules([$usage])->assertDeletable(CategoryFake::shipped('statistics'));

        self::assertSame(['statistics'], $usage->asked);
    }

    public function testTheEssentialCategoryIsNeverDeleted(): void
    {
        self::assertSame(
            CategoryRuleReason::EssentialDeleted,
            $this->deleteReason(CategoryFake::shipped('necessary', true), [])
        );
    }

    public function testACategoryAnyUsageItemReportsIsNotDeleted(): void
    {
        self::assertSame(
            CategoryRuleReason::InUse,
            $this->deleteReason(
                CategoryFake::shipped('marketing'),
                [new CategoryUsageFake([]), new CategoryUsageFake(['marketing'])]
            )
        );
    }

    public function testEssentialDeletedIsTheReasonBeforeInUseAndNoUsageIsAsked(): void
    {
        $usage = new CategoryUsageFake(['necessary']);

        self::assertSame(
            CategoryRuleReason::EssentialDeleted,
            $this->deleteReason(CategoryFake::shipped('necessary', true), [$usage])
        );
        self::assertSame([], $usage->asked);
    }

    #[DataProvider('writes')]
    public function testAWriteRaisesTheRevisionExactlyWhenItChangesTheActiveCategories(
        ?RevisionCause $cause,
        ?CategoryFake $stored,
        ?CategoryFake $written
    ): void {
        self::assertSame($cause, $this->rules()->revisionCause($stored, $written));
    }

    /**
     * @return array<string, array{0: RevisionCause|null, 1: CategoryFake|null, 2: CategoryFake|null}>
     */
    public static function writes(): array
    {
        return [
            'a new category, active' => [RevisionCause::CategoryAdded, null, self::own()],
            'a new category, inactive' => [null, null, self::own()->setActive(false)],
            'an existing category becomes active' => [
                RevisionCause::CategoryActivated,
                self::stored('statistics')->setActive(false),
                CategoryFake::shipped('statistics'),
            ],
            'an existing category becomes inactive' => [
                RevisionCause::CategoryDeactivated,
                self::stored('statistics'),
                CategoryFake::shipped('statistics')->setActive(false),
            ],
            'an active category is deleted' => [RevisionCause::CategoryRemoved, self::stored('statistics'), null],
            'an inactive category is deleted' => [null, self::stored('statistics')->setActive(false), null],
            'a text of an active category changes' => [
                null,
                self::stored('statistics'),
                CategoryFake::shipped('statistics')->setText(0, 'Stats', 'How the store is used'),
            ],
            'the sort order of an active category changes' => [
                null,
                self::stored('statistics'),
                CategoryFake::shipped('statistics')->setSortOrder(99),
            ],
            'an inactive category changes and stays inactive' => [
                null,
                self::stored('statistics')->setActive(false),
                CategoryFake::shipped('statistics')->setActive(false)->setSortOrder(99),
            ],
        ];
    }

    /**
     * A merchant's own new category with a valid default text
     */
    private static function own(
        string $code = 'own',
        string $name = 'Own',
        string $description = 'Own description'
    ): CategoryFake {
        $category = new CategoryFake($code);
        $category->setText(0, $name, $description);

        return $category;
    }

    /**
     * A shipped category as it is stored
     */
    private static function stored(string $code, bool $essential = false): CategoryFake
    {
        return CategoryFake::shipped($code, $essential);
    }

    /**
     * A stored shipped category whose code was then set to another by hand
     */
    private static function shippedAs(string $code, string $newCode): CategoryFake
    {
        $category = CategoryFake::shipped($code);
        $category->code = $newCode;

        return $category;
    }

    private function saveReason(
        CategoryInterface $category,
        ?CategoryInterface $stored,
        bool $codeTaken,
        int $otherActive
    ): ?CategoryRuleReason {
        try {
            $this->rules()->assertSavable($category, $stored, $codeTaken, self::STORES, $otherActive);
        } catch (CategoryRuleException $exception) {
            return $exception->getReason();
        }

        return null;
    }

    /**
     * @param list<CategoryUsageFake> $usages
     */
    private function deleteReason(CategoryInterface $category, array $usages): ?CategoryRuleReason
    {
        try {
            $this->rules($usages)->assertDeletable($category);
        } catch (CategoryRuleException $exception) {
            return $exception->getReason();
        }

        return null;
    }

    /**
     * @param list<CategoryUsageFake> $usages
     */
    private function rules(array $usages = []): CategoryRules
    {
        return new CategoryRules(new CategoryCodeGrammar(), $usages);
    }
}
