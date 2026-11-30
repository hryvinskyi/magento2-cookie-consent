<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * Whether visits are counted, and how many visit reports may arrive, read from the default scope
 *
 * Counting is off unless the setting says otherwise. A value can reach the configuration without passing the
 * settings form, so a limit that is not a whole number in its range reads as its default; a limit of 0 means no
 * limit. Which browsers report is the observation sample ({@see BrowserReportSettingsInterface::getSample()}), so
 * every count browsers report rests on one sample.
 */
interface VisitSettingsInterface
{
    /** The milestone under which the moment counting was last switched on is kept */
    public const COUNTING_SINCE = 'visits_counting_since';

    /** How many visit reports one caller may send in a minute when nothing valid is stored */
    public const DEFAULT_CLIENT_LIMIT = 6;

    /** How many visit reports a store view may receive in a minute when nothing valid is stored */
    public const DEFAULT_STORE_LIMIT = 600;

    /**
     * Whether browsers in the sample report their visits
     *
     * @return bool
     */
    public function isCounting(): bool;

    /**
     * How many visit reports one caller may send in a minute, 0 to 1 000; 0 is no limit
     *
     * @return int
     */
    public function getClientLimitPerMinute(): int;

    /**
     * How many visit reports a store view may receive in a minute from all callers together
     *
     * From 0 to 100 000; 0 is no limit.
     *
     * @return int
     */
    public function getStoreLimitPerMinute(): int;
}
