<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * The settings of the advising run and of automatic declaration, one for the installation, read from the default
 * scope
 *
 * A value can reach the configuration without passing the settings form (the command line, a deployment file),
 * so nothing read here is trusted: each value outside its bounds reads as its default (see
 * SuggestionSettingsRange). Automatic declaration is on only for a stored "1"; a threshold never reads below 0.5,
 * a minimum of distinct days never below 1.
 */
interface SuggestionSettingsInterface
{
    /**
     * How many observations one scheduled run looks at, at most
     *
     * @return int
     */
    public function getRunLimit(): int;

    /**
     * How many seconds one run may call advisors for
     *
     * @return int
     */
    public function getRunSeconds(): int;

    /**
     * Whether a strong enough suggestion may become a tracker without a person; off unless switched on
     *
     * @return bool
     */
    public function isAutoDeclare(): bool;

    /**
     * The confidence a suggestion needs to be declared without a person, from 0.5 to 1
     *
     * @return float
     */
    public function getThreshold(): float;

    /**
     * On how many distinct days a name must have been seen to be declared without a person, from 1 to 30
     *
     * @return int
     */
    public function getMinDays(): int;

    /**
     * How many trackers one run may declare without a person, from 0 to 100; 0 declares none
     *
     * @return int
     */
    public function getRunCap(): int;

    /**
     * How many trackers one UTC day may see declared without a person, from 0 to 1 000; 0 declares none
     *
     * @return int
     */
    public function getDayCap(): int;
}
