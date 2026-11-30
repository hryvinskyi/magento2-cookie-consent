<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\Data\SeenAddressInterface;

/**
 * Creates the addresses stored rules held back
 */
interface SeenAddressFactoryInterface
{
    /**
     * An address a rule held back
     *
     * @param string $address
     * @param list<string> $paths
     * @param int $morePaths
     * @param int $sightings
     * @param string $lastSeenOn YYYY-MM-DD
     * @return SeenAddressInterface
     */
    public function create(
        string $address,
        array $paths,
        int $morePaths,
        int $sightings,
        string $lastSeenOn
    ): SeenAddressInterface;
}
