<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\BannerCorner;
use Hryvinskyi\CookieConsent\Api\Data\BannerLayout;
use Hryvinskyi\CookieConsent\Api\Data\BannerLook;
use Hryvinskyi\CookieConsent\Api\Data\BarPosition;
use Hryvinskyi\CookieConsent\Api\Data\ButtonStyle;
use Hryvinskyi\CookieConsent\Api\Data\ColourScheme;
use Hryvinskyi\CookieConsent\Api\Data\CornerShape;
use Hryvinskyi\CookieConsent\Api\Data\SettingsTrigger;

/**
 * How the banner looks and where it sits on a store's storefront, read for one store view
 *
 * A value can reach the configuration without passing the settings form (a deployment file, the command line), so
 * nothing stored is trusted: a value that cannot be read as the setting reads as its default. The defaults are the
 * module's shipped ones: the ink look, the corner box, the bottom bar, the end corner, the device's colour scheme,
 * soft corners, ink buttons, the accent `#8c4a2b`, the floating settings button and the stacking level 900.
 *
 * @api
 */
interface BannerSettingsInterface
{
    /**
     * How the banner and its dialog look
     *
     * @param int $storeId
     * @return BannerLook
     */
    public function getLook(int $storeId): BannerLook;

    /**
     * Where and how large the banner is drawn
     *
     * @param int $storeId
     * @return BannerLayout
     */
    public function getLayout(int $storeId): BannerLayout;

    /**
     * The edge of the page the bar layout sits on; read whatever the layout is
     *
     * @param int $storeId
     * @return BarPosition
     */
    public function getBarPosition(int $storeId): BarPosition;

    /**
     * The bottom corner of the corner box and of the floating settings button
     *
     * @param int $storeId
     * @return BannerCorner
     */
    public function getCorner(int $storeId): BannerCorner;

    /**
     * Whether the banner is drawn light, dark, or as the visitor's device prefers
     *
     * @param int $storeId
     * @return ColourScheme
     */
    public function getColourScheme(int $storeId): ColourScheme;

    /**
     * How round the corners of the banner, its dialog and its buttons are
     *
     * @param int $storeId
     * @return CornerShape
     */
    public function getCorners(int $storeId): CornerShape;

    /**
     * The colour of the buttons under the ink look; read whatever the look is
     *
     * @param int $storeId
     * @return ButtonStyle
     */
    public function getButtons(int $storeId): ButtonStyle;

    /**
     * The accent colour: always `#` and six lower-case hexadecimal digits
     *
     * @param int $storeId
     * @return string
     */
    public function getAccent(int $storeId): string;

    /**
     * How a visitor reopens their choice once it is made
     *
     * @param int $storeId
     * @return SettingsTrigger
     */
    public function getTrigger(int $storeId): SettingsTrigger;

    /**
     * The z-index of every layer the banner draws: a whole number from 0 to 2 147 483 647
     *
     * @param int $storeId
     * @return int
     */
    public function getStackingLevel(int $storeId): int;
}
