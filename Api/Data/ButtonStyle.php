<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * The colour of the banner's buttons under the ink look
 *
 * The values are stored in the configuration, so they never change.
 *
 * @api
 */
enum ButtonStyle: string
{
    /** Black and white, like the look itself */
    case Ink = 'ink';

    /** The accent colour */
    case Own = 'own';
}
