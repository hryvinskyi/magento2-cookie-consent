<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\SeenAddressInterface;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\Data\SeenAddress;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\SeenAddressFactoryInterface;

/**
 * Creates the held-back addresses directly, as the generated factory would through the container
 */
class SeenAddressFactoryFake implements SeenAddressFactoryInterface
{
    public function create(
        string $address,
        array $paths,
        int $morePaths,
        int $sightings,
        string $lastSeenOn
    ): SeenAddressInterface {
        return new SeenAddress($address, $paths, $morePaths, $sightings, $lastSeenOn);
    }
}
