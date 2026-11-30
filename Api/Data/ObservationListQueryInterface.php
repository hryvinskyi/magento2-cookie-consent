<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What one page of the inbox shows: the tab, a search, and the slice
 *
 * Immutable and valid by construction (see the list query factory, the only way to make one). The tab is the
 * status the listed observations are in. A filter added later arrives as a further getter here, never as a second
 * query type.
 *
 * @api
 */
interface ObservationListQueryInterface
{
    /** The most rows one page holds */
    public const MAX_LIMIT = 200;

    /** The rows one page holds when the caller does not say */
    public const DEFAULT_LIMIT = 50;

    /**
     * The tab: the status of the observations listed
     *
     * @return ObservationStatus
     */
    public function getTab(): ObservationStatus;

    /**
     * The text searched for, trimmed; empty for every observation of the tab
     *
     * Matched without regard to letter case against the observed name, the provider an advisor suggested and the
     * host of the script that wrote the name, as a part of any of them.
     *
     * @return string
     */
    public function getSearch(): string;

    /**
     * Whether only the observations seen without consent in the last seven UTC days are listed
     *
     * Seen without consent means a visitor's browser reported the name before a choice or after a refusal.
     *
     * @return bool
     */
    public function isFlaggedOnly(): bool;

    /**
     * How many rows of the tab come before the page, 0 or more
     *
     * @return int
     */
    public function getOffset(): int;

    /**
     * How many rows the page holds at most, 1 to MAX_LIMIT
     *
     * @return int
     */
    public function getLimit(): int;
}
