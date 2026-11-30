<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How the banner and its dialog look on the storefront
 *
 * The values are stored in the configuration, so they never change.
 *
 * @api
 */
enum BannerLook: string
{
    /** Black on white, with buttons in the same two colours or the accent colour */
    case Ink = 'ink';

    /** Always the opposite of the page: dark on a light page, light on a dark one */
    case Contrast = 'contrast';

    /** Tinted with the accent colour */
    case Paper = 'paper';

    /**
     * The corner shape the look is drawn with: choosing a look in the admin sets the banner's corners to it
     *
     * @return CornerShape
     */
    public function ownCorners(): CornerShape
    {
        return match ($this) {
            self::Ink => CornerShape::Soft,
            self::Contrast, self::Paper => CornerShape::Round,
        };
    }
}
