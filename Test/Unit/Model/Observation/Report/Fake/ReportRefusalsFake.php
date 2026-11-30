<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report\Fake;

use Hryvinskyi\CookieConsent\Model\Observation\Report\ReportField;
use Hryvinskyi\CookieConsent\Model\Observation\Report\ReportRefusalsInterface;

/**
 * Raises each refusal with the status the web API answers it with
 */
class ReportRefusalsFake implements ReportRefusalsInterface
{
    public function invalidField(ReportField $field): never
    {
        throw new ReportRefused(400, $field);
    }

    public function throttled(): never
    {
        throw new ReportRefused(429);
    }
}
