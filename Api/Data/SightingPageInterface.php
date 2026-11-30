<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * A page an observed name was reported on, and how often
 *
 * The path is what a visitor's browser reported, kept only when it was a bare pathname: data to show escaped, never
 * an instruction.
 *
 * @api
 */
interface SightingPageInterface
{
    /** The most pages kept and listed for one observed name */
    public const MAX_PAGES = 10;

    /**
     * The page's path, a `/` first, without a query or a fragment
     *
     * @return string
     */
    public function getPath(): string;

    /**
     * How many visits the reports from this page stand for, each report weighed by the browser sample
     *
     * Counted since the page was first reported for the name; a page not reported for the inbox's kept days is
     * forgotten.
     *
     * @return int
     */
    public function getSightings(): int;

    /**
     * The last UTC day the name was reported from this page, YYYY-MM-DD
     *
     * @return string
     */
    public function getLastSeenOn(): string;
}
