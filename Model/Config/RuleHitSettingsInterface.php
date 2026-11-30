<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * How many rule hit reports may arrive, read from the default scope
 *
 * A value can reach the configuration without passing a settings form, so a limit that is not a whole number in its
 * range reads as its default; a limit of 0 means no limit. Which browsers report is the observation sample
 * ({@see BrowserReportSettingsInterface::getSample()}), so every count browsers report rests on one sample.
 */
interface RuleHitSettingsInterface
{
    /** How many hit reports one caller may send in a minute when nothing valid is stored */
    public const DEFAULT_CLIENT_LIMIT = 6;

    /** How many hit reports a store view may receive in a minute when nothing valid is stored */
    public const DEFAULT_STORE_LIMIT = 600;

    /**
     * How many hit reports one caller may send in a minute, 0 to 1 000; 0 is no limit
     *
     * @return int
     */
    public function getClientLimitPerMinute(): int;

    /**
     * How many hit reports a store view may receive in a minute from all callers together
     *
     * From 0 to 100 000; 0 is no limit.
     *
     * @return int
     */
    public function getStoreLimitPerMinute(): int;
}
