<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How round the corners of the banner, its dialog and its buttons are
 *
 * The values are stored in the configuration, so they never change.
 *
 * @api
 */
enum CornerShape: string
{
    case Square = 'square';

    case Soft = 'soft';

    case Round = 'round';
}
