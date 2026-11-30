<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit\Factory;

use Hryvinskyi\CookieConsent\Api\Data\SeenAddressInterface;
use Hryvinskyi\CookieConsent\Api\Data\SeenAddressInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\SeenAddressFactoryInterface;

/**
 * Delegates to the generated factory of the held-back address contract
 */
class SeenAddressFactoryAdapter implements SeenAddressFactoryInterface
{
    /**
     * @param SeenAddressInterfaceFactory $generated
     */
    public function __construct(private readonly SeenAddressInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $address,
        array $paths,
        int $morePaths,
        int $sightings,
        string $lastSeenOn
    ): SeenAddressInterface {
        return $this->generated->create([
            'address' => $address,
            'paths' => $paths,
            'morePaths' => $morePaths,
            'sightings' => $sightings,
            'lastSeenOn' => $lastSeenOn,
        ]);
    }
}
