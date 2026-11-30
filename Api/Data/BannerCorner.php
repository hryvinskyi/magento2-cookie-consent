<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * Which bottom corner the corner box and the floating settings button take
 *
 * Named by reading direction, not by side: the end is the right-hand side in a left-to-right language and the
 * left-hand side in a right-to-left one. The values are stored in the configuration, so they never change.
 *
 * @api
 */
enum BannerCorner: string
{
    case End = 'end';

    case Start = 'start';
}
