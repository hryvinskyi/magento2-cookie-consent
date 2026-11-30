<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake;

/**
 * A refusal of a rule hit report, with the HTTP status the web API would answer
 */
class HitRefused extends \RuntimeException
{
    public function __construct(public readonly int $status)
    {
        parent::__construct('Refused with ' . $status);
    }
}
