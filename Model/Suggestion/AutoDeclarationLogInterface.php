<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

/**
 * Which suggestions were declared without a person, and on which UTC day: what the day's cap counts
 *
 * An entry is the day stamped on the suggestion's own row. It stays when the tracker is undone, so a declaration
 * that was undone still counts for its day. Only automatic declaration reads or writes it.
 */
interface AutoDeclarationLogInterface
{
    /**
     * Note that the advisor's suggestion for the observation was declared without a person on this day
     *
     * One statement, inside the caller's transaction.
     *
     * @param int $observationId
     * @param string $advisor
     * @param string $day the UTC day, YYYY-MM-DD
     * @return void
     */
    public function stamp(int $observationId, string $advisor, string $day): void;

    /**
     * How many suggestions were declared without a person on this day
     *
     * @param string $day the UTC day, YYYY-MM-DD
     * @return int
     */
    public function countOn(string $day): int;
}
