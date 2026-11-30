<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\ConsentFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Model\Consent\Consent;

/**
 * Builds the real consent, as the container's factory would
 */
class ConsentFactoryFake implements ConsentFactoryInterface
{
    public function undecided(array $allowedCodes): ConsentInterface
    {
        return new Consent($allowedCodes);
    }

    public function decided(array $allowedCodes, string $id, DecisionMethod $method, int $decidedAt): ConsentInterface
    {
        return new Consent($allowedCodes, $id, $decidedAt, $method);
    }
}
