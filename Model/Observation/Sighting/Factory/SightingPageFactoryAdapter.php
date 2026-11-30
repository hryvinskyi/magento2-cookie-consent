<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Sighting\Factory;

use Hryvinskyi\CookieConsent\Api\Data\SightingPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\SightingPageInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Observation\Sighting\SightingPageFactoryInterface;

/**
 * Delegates to the generated factory of the sighting page contract
 */
class SightingPageFactoryAdapter implements SightingPageFactoryInterface
{
    /**
     * @param SightingPageInterfaceFactory $generated
     */
    public function __construct(private readonly SightingPageInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(string $path, int $sightings, string $lastSeenOn): SightingPageInterface
    {
        return $this->generated->create(['path' => $path, 'sightings' => $sightings, 'lastSeenOn' => $lastSeenOn]);
    }
}
