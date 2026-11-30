<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Api\Data\UncoveredHostInterface;

/**
 * Creates the hosts no active rule covers
 */
interface UncoveredHostFactoryInterface
{
    /**
     * A host no active rule covers
     *
     * @param string $host
     * @param list<string> $names
     * @param ObservationState $flag
     * @param float $share
     * @param ShareBasis $shareBasis
     * @param string $suggestedName
     * @param string|null $suggestedCategory
     * @return UncoveredHostInterface
     */
    public function create(
        string $host,
        array $names,
        ObservationState $flag,
        float $share,
        ShareBasis $shareBasis,
        string $suggestedName,
        ?string $suggestedCategory
    ): UncoveredHostInterface;
}
