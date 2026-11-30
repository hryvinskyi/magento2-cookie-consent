<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit\Factory;

use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Api\Data\UncoveredHostInterface;
use Hryvinskyi\CookieConsent\Api\Data\UncoveredHostInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\UncoveredHostFactoryInterface;

/**
 * Delegates to the generated factory of the uncovered host contract
 */
class UncoveredHostFactoryAdapter implements UncoveredHostFactoryInterface
{
    /**
     * @param UncoveredHostInterfaceFactory $generated
     */
    public function __construct(private readonly UncoveredHostInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $host,
        array $names,
        ObservationState $flag,
        float $share,
        ShareBasis $shareBasis,
        string $suggestedName,
        ?string $suggestedCategory
    ): UncoveredHostInterface {
        return $this->generated->create([
            'host' => $host,
            'names' => $names,
            'flag' => $flag,
            'share' => $share,
            'shareBasis' => $shareBasis,
            'suggestedName' => $suggestedName,
            'suggestedCategory' => $suggestedCategory,
        ]);
    }
}
