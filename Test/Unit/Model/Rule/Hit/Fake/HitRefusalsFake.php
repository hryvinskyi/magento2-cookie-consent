<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake;

use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitRefusalsInterface;

/**
 * Refuses with the status the web API would answer, so a test sees which refusal ended the call
 */
class HitRefusalsFake implements HitRefusalsInterface
{
    public function invalidHits(): never
    {
        throw new HitRefused(400);
    }

    public function throttled(): never
    {
        throw new HitRefused(429);
    }
}
