<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * Whether the banner is drawn light, dark, or as the visitor's device prefers
 *
 * The values are stored in the configuration, so they never change.
 *
 * @api
 */
enum ColourScheme: string
{
    case Light = 'light';

    case Dark = 'dark';

    /** Follows the colour scheme the visitor's device asks for */
    case Auto = 'auto';
}
