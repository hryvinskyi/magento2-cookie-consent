<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How a visitor reopens their choice once it is made
 *
 * The values are stored in the configuration, so they never change.
 *
 * @api
 */
enum SettingsTrigger: string
{
    /** A floating button in a bottom corner of every page */
    case Float = 'float';

    /** A link in the page footer */
    case Footer = 'footer';
}
