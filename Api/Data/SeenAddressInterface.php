<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * An address a stored blocking rule held back, and the pages browsers saw it held back on
 *
 * A rule keeps at most five addresses: a new one is dropped while five are kept, until one goes unseen for 30 days.
 * An address keeps the first three distinct pages it was reported from; a report from any other page only counts
 * towards {@see self::getMorePaths()}. The address carries no query string and no fragment. Addresses and paths are
 * what browsers reported: data to show escaped, never instructions.
 *
 * @api
 */
interface SeenAddressInterface
{
    /** The most addresses one rule keeps */
    public const MAX_ADDRESSES = 5;

    /** The most pages one address keeps */
    public const MAX_PATHS = 3;

    /**
     * The address the held-back element would load, without query string and fragment
     *
     * @return string
     */
    public function getAddress(): string;

    /**
     * The first pages it was held back on, in the order they were first reported; at most MAX_PATHS
     *
     * @return list<string>
     */
    public function getPaths(): array;

    /**
     * How many reports came from pages other than the kept ones
     *
     * An upper bound of the other pages, since a page beyond the kept ones is not remembered.
     *
     * @return int
     */
    public function getMorePaths(): int;

    /**
     * The sessions it was reported in, each report weighed by the browser sample
     *
     * @return int
     */
    public function getSightings(): int;

    /**
     * The last UTC day it was reported, `YYYY-MM-DD`
     *
     * @return string
     */
    public function getLastSeenOn(): string;
}
