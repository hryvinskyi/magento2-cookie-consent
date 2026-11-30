<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake;

use Hryvinskyi\CookieConsent\Model\Check\CheckFingerprintInterface;

/**
 * A fingerprint that is what it is told
 */
class FingerprintFake implements CheckFingerprintInterface
{
    public function __construct(public string $fingerprint = 'settings-1')
    {
    }

    public function of(int $storeId): string
    {
        return hash('sha256', $this->fingerprint);
    }
}
