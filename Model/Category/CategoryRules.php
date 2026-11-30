<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\CategoryUsageInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryTextInterface;
use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleReason;
use Hryvinskyi\CookieConsent\Model\Revision\PolicyRevision;

/**
 * What a save or a delete of a category may do
 *
 * Exactly one category is essential, and it exists by installation: a new category is never essential, the flag
 * and the code never change, the essential category is always active and is never deleted. A policy holds at most
 * 32 categories, so no save may leave more active. A category that anything still refers to is not deleted; what
 * refers to categories is told by the usage pool, so these rules name none of it.
 *
 * Checks run in a fixed order and the first failure is the reason (see the reason enum). What only storage knows
 * — the stored row, whether a code is taken, which stores exist, how many other categories are active — is handed
 * in by the caller.
 *
 * A write that changes the set of active category codes asks every visitor again: the rules also say which
 * revision cause such a write is, and that any other write — a text, a sort order, a category that stays inactive
 * — is none. A write of several categories asks once, whatever the number of codes it changes.
 */
class CategoryRules
{
    public const MAX_ACTIVE = 32;
    public const MAX_SORT_ORDER = 9999;
    public const MAX_NAME_LENGTH = 100;
    public const MAX_DESCRIPTION_LENGTH = 1000;

    private const DEFAULT_STORE_ID = 0;

    private const ABSENT = 'absent';
    private const INACTIVE = 'inactive';
    private const ACTIVE = 'active';

    /**
     * The revision cause of a write, by the category's state before it and after it; a pair not listed is none
     *
     * @var array<string, array<string, RevisionCause>>
     */
    private const REVISION_CAUSES = [
        self::ABSENT => [self::ACTIVE => RevisionCause::CategoryAdded],
        self::INACTIVE => [self::ACTIVE => RevisionCause::CategoryActivated],
        self::ACTIVE => [
            self::INACTIVE => RevisionCause::CategoryDeactivated,
            self::ABSENT => RevisionCause::CategoryRemoved,
        ],
    ];

    /**
     * @var list<CategoryUsageInterface>
     */
    private readonly array $usages;

    /**
     * @param CategoryCodeGrammarInterface $grammar
     * @param array<array-key,CategoryUsageInterface> $usages the usage pool, from any module
     */
    public function __construct(
        private readonly CategoryCodeGrammarInterface $grammar,
        array $usages = []
    ) {
        $this->usages = array_values($usages);
    }

    /**
     * Refuse a save the rules do not allow
     *
     * @param CategoryInterface $category what is being saved
     * @param CategoryInterface|null $stored the stored row of the same id, read again; null for a new category
     * @param bool $codeTaken whether a stored category has the code; consulted for a new category only
     * @param list<int> $storeIds the stores that exist
     * @param int $otherActive the number of active categories other than this one, in the state the write leaves:
     *     a write of several categories counts them as it leaves them, so it is judged by where it ends, not by a
     *     state it passes through
     * @return void
     * @throws CategoryRuleException
     */
    public function assertSavable(
        CategoryInterface $category,
        ?CategoryInterface $stored,
        bool $codeTaken,
        array $storeIds,
        int $otherActive
    ): void {
        if ($stored === null) {
            $this->assertCreatable($category, $codeTaken);
        } else {
            $this->assertChangeable($category, $stored);
        }

        $this->assertTexts($category, $storeIds);
        if ($category->getSortOrder() < 0 || $category->getSortOrder() > self::MAX_SORT_ORDER) {
            $this->refuse(CategoryRuleReason::SortOrder);
        }
        if ($category->isActive() && $otherActive + 1 > self::MAX_ACTIVE) {
            $this->refuse(CategoryRuleReason::TooManyActive);
        }
    }

    /**
     * Refuse a delete the rules do not allow
     *
     * @param CategoryInterface $category the stored category
     * @return void
     * @throws CategoryRuleException
     */
    public function assertDeletable(CategoryInterface $category): void
    {
        if ($category->isEssential()) {
            $this->refuse(CategoryRuleReason::EssentialDeleted);
        }
        foreach ($this->usages as $usage) {
            if ($usage->isUsed($category->getCode())) {
                $this->refuse(CategoryRuleReason::InUse);
            }
        }
    }

    /**
     * Why a write raises the policy revision, or null when it leaves the set of active categories as it was
     *
     * @param CategoryInterface|null $stored the category as stored before the write; null for a new one
     * @param CategoryInterface|null $written the category as the write leaves it; null for a delete
     * @return RevisionCause|null
     */
    public function revisionCause(?CategoryInterface $stored, ?CategoryInterface $written): ?RevisionCause
    {
        return self::REVISION_CAUSES[$this->presence($stored)][$this->presence($written)] ?? null;
    }

    /**
     * Why a write of several categories raises the policy revision once, and the detail of that raise
     *
     * The codes that enter or leave the set of active categories decide it. One such code: that category's own cause,
     * with its code as the detail, as a write of that category alone would raise. Several: the cause for several
     * categories, with the codes sorted and joined by commas, cut after the last code that fits the detail's limit.
     * None: no raise.
     *
     * @param list<array{0:CategoryInterface|null,1:CategoryInterface}> $writes each category as stored before the
     *     write (null for a new one) and as the write leaves it
     * @return array{cause:RevisionCause,detail:string}|null null when the set of active categories is unchanged
     */
    public function batchRevisionCause(array $writes): ?array
    {
        $changed = [];
        foreach ($writes as [$stored, $written]) {
            $cause = $this->revisionCause($stored, $written);
            if ($cause !== null) {
                $changed[$written->getCode()] = $cause;
            }
        }

        $codes = array_map('strval', array_keys($changed));
        if (count($codes) === 1) {
            return ['cause' => $changed[$codes[0]], 'detail' => $codes[0]];
        }
        if ($codes === []) {
            return null;
        }
        sort($codes, SORT_STRING);

        return ['cause' => RevisionCause::CategoriesChanged, 'detail' => $this->joinedCodes($codes)];
    }

    /**
     * The codes joined by commas, ending at the last whole code that keeps the detail within its limit
     *
     * @param list<string> $codes
     * @return string
     */
    private function joinedCodes(array $codes): string
    {
        $detail = '';
        foreach ($codes as $code) {
            $longer = $detail === '' ? $code : $detail . ',' . $code;
            if (mb_strlen($longer, 'UTF-8') > PolicyRevision::MAX_DETAIL_LENGTH) {
                break;
            }
            $detail = $longer;
        }

        return $detail;
    }

    /**
     * The category's part in the set of active categories: absent, inactive or active
     *
     * @param CategoryInterface|null $category
     * @return string
     */
    private function presence(?CategoryInterface $category): string
    {
        if ($category === null) {
            return self::ABSENT;
        }

        return $category->isActive() ? self::ACTIVE : self::INACTIVE;
    }

    /**
     * The checks only a new category goes through
     *
     * @param CategoryInterface $category
     * @param bool $codeTaken
     * @return void
     * @throws CategoryRuleException
     */
    private function assertCreatable(CategoryInterface $category, bool $codeTaken): void
    {
        if (!$this->grammar->isValid($category->getCode())) {
            $this->refuse(CategoryRuleReason::CodeInvalid);
        }
        if ($category->isEssential()) {
            $this->refuse(CategoryRuleReason::EssentialNew);
        }
        if ($codeTaken) {
            $this->refuse(CategoryRuleReason::CodeTaken);
        }
    }

    /**
     * The checks only a stored category goes through
     *
     * @param CategoryInterface $category
     * @param CategoryInterface $stored
     * @return void
     * @throws CategoryRuleException
     */
    private function assertChangeable(CategoryInterface $category, CategoryInterface $stored): void
    {
        if ($category->getCode() !== $stored->getCode()) {
            $this->refuse(CategoryRuleReason::CodeChanged);
        }
        if ($category->isEssential() !== $stored->isEssential()) {
            $this->refuse(CategoryRuleReason::EssentialChanged);
        }
        if ($category->isEssential() && !$category->isActive()) {
            $this->refuse(CategoryRuleReason::EssentialInactive);
        }
    }

    /**
     * Each text in store-id order, then what the default text must supply
     *
     * @param CategoryInterface $category
     * @param list<int> $storeIds
     * @return void
     * @throws CategoryRuleException
     */
    private function assertTexts(CategoryInterface $category, array $storeIds): void
    {
        $texts = $category->getTexts();
        ksort($texts);
        foreach ($texts as $text) {
            $this->assertText($text, $storeIds);
        }

        $default = $category->getText(self::DEFAULT_STORE_ID);
        if ($category->getNamePhrase() === '' && ($default === null || trim($default->getName()) === '')) {
            $this->refuse(CategoryRuleReason::NameRequired);
        }
        if ($category->getDescriptionPhrase() === ''
            && ($default === null || trim($default->getDescription()) === '')
        ) {
            $this->refuse(CategoryRuleReason::DescriptionRequired);
        }
    }

    /**
     * One text: a store that exists, then a name and a description that fit
     *
     * @param CategoryTextInterface $text
     * @param list<int> $storeIds
     * @return void
     * @throws CategoryRuleException
     */
    private function assertText(CategoryTextInterface $text, array $storeIds): void
    {
        if ($text->getStoreId() !== self::DEFAULT_STORE_ID && !in_array($text->getStoreId(), $storeIds, true)) {
            $this->refuse(CategoryRuleReason::TextStore);
        }
        if (!$this->fits(trim($text->getName()), self::MAX_NAME_LENGTH, '')) {
            $this->refuse(CategoryRuleReason::NameInvalid);
        }
        if (!$this->fits(trim($text->getDescription()), self::MAX_DESCRIPTION_LENGTH, "\n")) {
            $this->refuse(CategoryRuleReason::DescriptionInvalid);
        }
    }

    /**
     * Whether the value is UTF-8, no longer than the limit, and free of control characters but the allowed ones
     *
     * A control character is any of Unicode's category Cc: C0, DEL and C1.
     *
     * @param string $value
     * @param int $maxLength in characters
     * @param string $allowedControls control characters the value may hold
     * @return bool
     */
    private function fits(string $value, int $maxLength, string $allowedControls): bool
    {
        if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > $maxLength) {
            return false;
        }
        $checked = $allowedControls === '' ? $value : str_replace(str_split($allowedControls), '', $value);

        return preg_match('/\p{Cc}/u', $checked) === 0;
    }

    /**
     * Refuse the change for this reason
     *
     * @param CategoryRuleReason $reason
     * @return never
     * @throws CategoryRuleException
     */
    private function refuse(CategoryRuleReason $reason): never
    {
        throw new CategoryRuleException($reason);
    }
}
