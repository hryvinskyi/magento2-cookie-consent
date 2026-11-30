<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake;

/**
 * A refusal as the recording fake raises it: the HTTP status the real one answers with
 */
class VisitRefused extends \RuntimeException
{
    public function __construct(public readonly int $status)
    {
        parent::__construct('Refused with ' . $status);
    }
}
