<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How the cookie guards treat a write
 *
 * An unknown storage name is never granted by being seen; only the strict mode holds it back.
 *
 * @api
 */
enum GuardMode: string
{
    /** No write is refused */
    case Off = 'off';

    /** A declared name is refused when its category is not granted; an unknown name is let through and reported */
    case Declared = 'declared';

    /** As declared, and an unknown name is treated as the category a setting names */
    case Strict = 'strict';
}
