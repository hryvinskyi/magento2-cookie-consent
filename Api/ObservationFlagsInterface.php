<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\FlaggedHostInterface;

/**
 * The waiting observed names set without consent, by the host that set them
 *
 * A period is the given number of UTC days up to and including today. A name counts once a visitor's browser
 * reported it in the period before a choice or after a refusal; a declared or an ignored name never counts, nor does
 * a report from a test request. The share's basis is the visits of the period when visits were counted the whole
 * period, and otherwise the browser sessions that reported anything in it. Nothing is written.
 *
 * @api
 */
interface ObservationFlagsInterface
{
    /** The longest period asked about: the sightings of a day are kept this many days */
    public const MAX_DAYS = 90;

    /**
     * Each host with waiting names set without consent in the period
     *
     * The worst flag first (before a choice, then after a refusal), then the widest seen, then the host in
     * alphabetical order; the names set by the shop's own pages under an empty host.
     *
     * @param int $days 1 to MAX_DAYS
     * @return list<FlaggedHostInterface>
     * @throws \InvalidArgumentException when the days are outside that range
     */
    public function flaggedWaiting(int $days): array;
}
