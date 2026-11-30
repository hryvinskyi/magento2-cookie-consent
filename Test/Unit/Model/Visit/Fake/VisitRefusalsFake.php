<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake;

use Hryvinskyi\CookieConsent\Model\Visit\VisitRefusalsInterface;

/**
 * Raises each refusal with the status the web API answers it with
 */
class VisitRefusalsFake implements VisitRefusalsInterface
{
    public function invalidKind(): never
    {
        throw new VisitRefused(400);
    }

    public function throttled(): never
    {
        throw new VisitRefused(429);
    }
}
