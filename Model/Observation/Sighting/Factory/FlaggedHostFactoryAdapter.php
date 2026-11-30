<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Sighting\Factory;

use Hryvinskyi\CookieConsent\Api\Data\FlaggedHostInterface;
use Hryvinskyi\CookieConsent\Api\Data\FlaggedHostInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Model\Observation\Sighting\FlaggedHostFactoryInterface;

/**
 * Delegates to the generated factory of the flagged host contract
 */
class FlaggedHostFactoryAdapter implements FlaggedHostFactoryInterface
{
    /**
     * @param FlaggedHostInterfaceFactory $generated
     */
    public function __construct(private readonly FlaggedHostInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $host,
        array $names,
        ObservationState $flag,
        int $sightings,
        float $share,
        ShareBasis $shareBasis
    ): FlaggedHostInterface {
        return $this->generated->create([
            'host' => $host,
            'names' => $names,
            'flag' => $flag,
            'sightings' => $sightings,
            'share' => $share,
            'shareBasis' => $shareBasis,
        ]);
    }
}
