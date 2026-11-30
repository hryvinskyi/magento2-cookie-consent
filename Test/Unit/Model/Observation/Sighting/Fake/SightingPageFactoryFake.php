<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake;

use Hryvinskyi\CookieConsent\Api\Data\SightingPageInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Sighting\SightingPage;
use Hryvinskyi\CookieConsent\Model\Observation\Sighting\SightingPageFactoryInterface;

/**
 * Creates the module's own sighting pages, as the container would
 */
class SightingPageFactoryFake implements SightingPageFactoryInterface
{
    public function create(string $path, int $sightings, string $lastSeenOn): SightingPageInterface
    {
        return new SightingPage($path, $sightings, $lastSeenOn);
    }
}
