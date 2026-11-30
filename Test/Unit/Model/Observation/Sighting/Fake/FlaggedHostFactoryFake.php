<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake;

use Hryvinskyi\CookieConsent\Api\Data\FlaggedHostInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Model\Observation\Sighting\FlaggedHost;
use Hryvinskyi\CookieConsent\Model\Observation\Sighting\FlaggedHostFactoryInterface;

/**
 * Creates the module's own flagged hosts, as the container would
 */
class FlaggedHostFactoryFake implements FlaggedHostFactoryInterface
{
    public function create(
        string $host,
        array $names,
        ObservationState $flag,
        int $sightings,
        float $share,
        ShareBasis $shareBasis
    ): FlaggedHostInterface {
        return new FlaggedHost($host, $names, $flag, $sightings, $share, $shareBasis);
    }
}
