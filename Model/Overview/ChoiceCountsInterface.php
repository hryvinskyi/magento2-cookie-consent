<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview;

/**
 * Reads the counts the choice figures are made of: the three choices, the privacy-signal decisions and the asked
 * visits, per day or per store view, and the grants per category
 *
 * Withdrawals are not read. Days are written YYYY-MM-DD and lie within the statistics' longest range.
 *
 * @phpstan-type CountsOfChoices array{accept_all: int, custom: int, reject_all: int, signal: int, asked: int}
 */
interface ChoiceCountsInterface
{
    /** Counts with nothing in them */
    public const NONE = ['accept_all' => 0, 'custom' => 0, 'reject_all' => 0, 'signal' => 0, 'asked' => 0];

    /**
     * The counts of each day in the range that has one
     *
     * @param string $from
     * @param string $to
     * @param int|null $storeId one store view; null adds every store view up
     * @return array<string, CountsOfChoices> day → counts
     */
    public function perDay(string $from, string $to, ?int $storeId): array;

    /**
     * The counts in the range of each store view that has one, from one query per table
     *
     * @param string $from
     * @param string $to
     * @return array<int, CountsOfChoices> store view id → counts
     */
    public function perStore(string $from, string $to): array;

    /**
     * How many decisions in the range granted each category
     *
     * @param string $from
     * @param string $to
     * @param int|null $storeId one store view; null adds every store view up
     * @return array<string, int> category code → decisions
     */
    public function grants(string $from, string $to, ?int $storeId): array;
}
