<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * Which edge of the page the bar layout sits on
 *
 * The values are stored in the configuration, so they never change.
 *
 * @api
 */
enum BarPosition: string
{
    case Bottom = 'bottom';

    case Top = 'top';
}
