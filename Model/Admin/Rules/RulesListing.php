<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Rules;

use Hryvinskyi\CookieConsent\Api\ContributedRulesInterface;
use Hryvinskyi\CookieConsent\Api\RuleActivityInterface;

/**
 * Everything the Blocking rules page lists, read now:
 * `{"rules": [row], "contributed": [row], "uncovered": [host], "categories": [category], "howItWorks": [sentence],
 * "days": n, "staleDays": n}`
 *
 * The merchant's rules come with what each held back over the last `days` days, the hosts without a rule are those
 * of the same period, `staleDays` is how long a rule that is on may match nothing before it is called stale, and the
 * contributed rows and sentences are what the sources say of themselves. The page's first
 * state, the list endpoint and every write answer all carry this one shape.
 *
 * @phpstan-import-type RuleRow from RuleRowsPresenter
 * @phpstan-import-type ContributedRow from ContributedRowsPresenter
 * @phpstan-import-type UncoveredRow from UncoveredHostsPresenter
 * @phpstan-import-type CategoryOption from RuleCategories
 * @phpstan-type Listing array{rules: list<RuleRow>, contributed: list<ContributedRow>, uncovered: list<UncoveredRow>,
 *     categories: list<CategoryOption>, howItWorks: list<string>, days: int, staleDays: int}
 */
class RulesListing
{
    /** The period the activity and the hosts without a rule are read over */
    public const DAYS = 7;

    /**
     * @param RuleRowsPresenter $rules
     * @param ContributedRulesInterface $contributed
     * @param ContributedRowsPresenter $contributedRows
     * @param HowItWorksLines $howItWorks
     * @param UncoveredHostsPresenter $uncovered
     * @param RuleCategories $categories
     */
    public function __construct(
        private readonly RuleRowsPresenter $rules,
        private readonly ContributedRulesInterface $contributed,
        private readonly ContributedRowsPresenter $contributedRows,
        private readonly HowItWorksLines $howItWorks,
        private readonly UncoveredHostsPresenter $uncovered,
        private readonly RuleCategories $categories
    ) {
    }

    /**
     * The listing as it is now
     *
     * @return Listing
     */
    public function of(): array
    {
        $contributed = $this->contributed->describeAll();

        return [
            'rules' => $this->rules->rows(self::DAYS),
            'contributed' => $this->contributedRows->rows($contributed),
            'uncovered' => $this->uncovered->rows(self::DAYS),
            'categories' => $this->categories->all(),
            'howItWorks' => $this->howItWorks->of($contributed),
            'days' => self::DAYS,
            'staleDays' => RuleActivityInterface::STALE_DAYS,
        ];
    }
}
