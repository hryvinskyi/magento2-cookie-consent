<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StatusFactInterface;
use Hryvinskyi\CookieConsent\Api\StatusFactFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Status\StatusFact;

/**
 * Builds the module's own fact class, as the generated factory does
 */
class StatusFactFactoryFake implements StatusFactFactoryInterface
{
    public function create(string $code, string $label, string $value): StatusFactInterface
    {
        return new StatusFact($code, $label, $value);
    }
}
