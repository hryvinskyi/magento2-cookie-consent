<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Report;

/**
 * A field of a browser's report, by its JSON key: what a refusal names instead of the value it refused
 */
enum ReportField: string
{
    case Names = 'names';
    case Storage = 'storage';
}
