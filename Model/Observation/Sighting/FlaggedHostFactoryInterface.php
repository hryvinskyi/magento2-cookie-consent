<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Sighting;

use Hryvinskyi\CookieConsent\Api\Data\FlaggedHostInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;

/**
 * Creates the hosts that set waiting names without consent
 */
interface FlaggedHostFactoryInterface
{
    /**
     * A flagged host
     *
     * @param string $host empty for the shop's own pages
     * @param list<string> $names
     * @param ObservationState $flag
     * @param int $sightings
     * @param float $share
     * @param ShareBasis $shareBasis
     * @return FlaggedHostInterface
     */
    public function create(
        string $host,
        array $names,
        ObservationState $flag,
        int $sightings,
        float $share,
        ShareBasis $shareBasis
    ): FlaggedHostInterface;
}
