<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * Where and how large the banner is drawn
 *
 * The values are stored in the configuration, so they never change.
 *
 * @api
 */
enum BannerLayout: string
{
    /** A band across the whole width, at the top or the bottom of the page */
    case Bar = 'bar';

    /** A box in a bottom corner */
    case Box = 'box';

    /** A dialog in the middle of the page */
    case Dialog = 'dialog';
}
