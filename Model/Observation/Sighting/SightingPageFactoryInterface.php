<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Sighting;

use Hryvinskyi\CookieConsent\Api\Data\SightingPageInterface;

/**
 * Creates the pages an observed name was reported on
 */
interface SightingPageFactoryInterface
{
    /**
     * A page
     *
     * @param string $path
     * @param int $sightings
     * @param string $lastSeenOn YYYY-MM-DD
     * @return SightingPageInterface
     */
    public function create(string $path, int $sightings, string $lastSeenOn): SightingPageInterface;
}
