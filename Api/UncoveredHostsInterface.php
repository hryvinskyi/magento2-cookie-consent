<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\UncoveredHostInterface;

/**
 * The hosts that set waiting names without consent while no active blocking rule covers them
 *
 * The hosts are those the observation flags list for the period ({@see ObservationFlagsInterface::flaggedWaiting()}),
 * in their order. A host is covered when an active script rule of any store view — the merchant's own or one another
 * module contributes — has an address pattern whose host, read up to its first `/`, is the host itself or a suffix
 * of it on a label boundary; a pattern led by `*.` covers only the hosts below it. Names the shop's own pages set
 * have no host, and no rule could hold them back, so they are not listed. A store view whose rules cannot be read
 * covers nothing. Nothing is written.
 *
 * @api
 */
interface UncoveredHostsInterface
{
    /**
     * Each host with waiting names set without consent in the period that no active script rule covers
     *
     * @param int $days 1 to {@see ObservationFlagsInterface::MAX_DAYS}
     * @return list<UncoveredHostInterface>
     * @throws \InvalidArgumentException when the days are outside that range
     */
    public function list(int $days = 7): array;
}
