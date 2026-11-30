<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * One page of a record search: its records newest first, the cursor of the next page and how many match in all
 *
 * The total counts every record the filters match, every page together, regardless of the cursor — exactly up to a
 * cap, past which it holds the cap and says so, so a count never reads more rows than that.
 *
 * @api
 */
interface RecordPageInterface
{
    /**
     * The records of the page, newest first
     *
     * @return list<ConsentRecordInterface>
     */
    public function getRecords(): array;

    /**
     * The cursor that asks for the next, older page; null when this page is the last
     *
     * @return int|null
     */
    public function getNextBefore(): ?int;

    /**
     * How many records the filters match in all, at most the cap
     *
     * @return int
     */
    public function getTotal(): int;

    /**
     * Whether more records match than the total says: the count stopped at its cap
     *
     * @return bool
     */
    public function isTotalCapped(): bool;
}
