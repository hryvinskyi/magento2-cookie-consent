<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Api\Data\UncoveredHostInterface;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\Data\UncoveredHost;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\UncoveredHostFactoryInterface;

/**
 * Creates the uncovered hosts directly, as the generated factory would through the container
 */
class UncoveredHostFactoryFake implements UncoveredHostFactoryInterface
{
    public function create(
        string $host,
        array $names,
        ObservationState $flag,
        float $share,
        ShareBasis $shareBasis,
        string $suggestedName,
        ?string $suggestedCategory
    ): UncoveredHostInterface {
        return new UncoveredHost($host, $names, $flag, $share, $shareBasis, $suggestedName, $suggestedCategory);
    }
}
