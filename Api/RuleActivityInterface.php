<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\RuleActivityInterface as RuleActivityDataInterface;

/**
 * How often each of the merchant's stored blocking rules held something back, what it held back, and whether it
 * stopped matching
 *
 * A hit is one rule in one browser session of the sample that it held something back in, weighed by the sample when
 * the server took it; every store view adds to the same rule. A period is the given number of UTC days up to and
 * including today. The share's basis is the visits of the period when visits were counted the whole period, and
 * otherwise the sessions that sent a hit report in it, each counted on its first report.
 *
 * A rule is stale when it is on, was stored more than 30 days ago, held nothing back in the last 30 UTC days, and
 * hit reports did arrive in those days: with no reports at all a store may simply not report, so nothing is called
 * stale. Nothing is written.
 *
 * @api
 */
interface RuleActivityInterface
{
    /** The longest period asked about: the hits of a day are kept this many days */
    public const MAX_DAYS = 90;

    /** The days without a hit after which an active rule is stale */
    public const STALE_DAYS = 30;

    /**
     * The activity of every stored rule, on or off, over the period
     *
     * @param int $days 1 to MAX_DAYS
     * @return array<int, RuleActivityDataInterface> by rule id, in rule id order
     * @throws \InvalidArgumentException when the days are outside that range
     */
    public function forRules(int $days = 7): array;
}
