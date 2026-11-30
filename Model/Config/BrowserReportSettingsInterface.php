<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * How much visitors' browsers may report to the observation inbox, read from the default scope
 *
 * A value can reach the configuration without passing the settings form, so nothing read here is trusted: a limit
 * that is not a whole number in its range reads as its default, a sample that is not a number from 0 to 1 reads as
 * 0.1. A limit of 0 means no limit; a sample of 0 means no browser reports, while the inbox still takes what the
 * server sees itself.
 */
interface BrowserReportSettingsInterface
{
    /** The share of browser sessions that report when nothing valid is stored */
    public const DEFAULT_SAMPLE = 0.1;

    /**
     * How many reports one caller may send in a minute, 0 to 1 000; 0 is no limit
     *
     * @return int
     */
    public function getClientLimitPerMinute(): int;

    /**
     * How many reports a store view may receive in a minute from all callers together, 0 to 100 000; 0 is no limit
     *
     * @return int
     */
    public function getStoreLimitPerMinute(): int;

    /**
     * The share of browser sessions that report what they see, from 0 to 1
     *
     * @return float
     */
    public function getSample(): float;
}
