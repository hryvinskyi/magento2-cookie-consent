<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * Which consent records a search asks for, and which page of them
 *
 * Valid by construction: the limit is 1 to 50, the times are unix seconds of 0 or more, the store id 0 to 65 535,
 * the cursor a record id of 1 or more. Every filter left out matches every record; test-mode records are left out
 * unless asked for. Pages run newest first and are reached by the cursor only, never by an offset.
 *
 * @api
 */
interface RecordQueryInterface
{
    public const MAX_LIMIT = 50;

    /**
     * Records the server recorded at this time or later, in unix seconds; null for no lower bound
     *
     * @return int|null
     */
    public function getFrom(): ?int;

    /**
     * Records the server recorded before this time, in unix seconds; null for no upper bound
     *
     * @return int|null
     */
    public function getTo(): ?int;

    /**
     * Records of this store view only; null for every store view
     *
     * @return int|null
     */
    public function getStoreId(): ?int;

    /**
     * Records of this decision method only; null for every method
     *
     * @return DecisionMethod|null
     */
    public function getMethod(): ?DecisionMethod;

    /**
     * Whether records made in test mode are listed and counted too
     *
     * @return bool
     */
    public function includesTest(): bool;

    /**
     * The page starts below this cursor, taken from the previous page; null for the newest records
     *
     * @return int|null
     */
    public function getBefore(): ?int;

    /**
     * How many records a page holds at most, 1 to 50
     *
     * @return int
     */
    public function getLimit(): int;
}
