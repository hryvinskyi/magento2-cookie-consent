<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Hryvinskyi\ConfigurationFields\Api\HexColourFormatInterface;
use Hryvinskyi\CookieConsent\Api\BannerSettingsInterface;
use Hryvinskyi\CookieConsent\Api\Data\BannerCorner;
use Hryvinskyi\CookieConsent\Api\Data\BannerLayout;
use Hryvinskyi\CookieConsent\Api\Data\BannerLook;
use Hryvinskyi\CookieConsent\Api\Data\BarPosition;
use Hryvinskyi\CookieConsent\Api\Data\ButtonStyle;
use Hryvinskyi\CookieConsent\Api\Data\ColourScheme;
use Hryvinskyi\CookieConsent\Api\Data\CornerShape;
use Hryvinskyi\CookieConsent\Api\Data\SettingsTrigger;
use Hryvinskyi\CookieConsent\Model\Config\Backend\StackingLevel;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the banner's look and placement of a store view from the configuration, checked again on every read
 *
 * A choice is read as its enum value exactly as the settings form stores it; anything else is the default. The
 * accent is read through the colour format a save keeps (surrounding whitespace dropped, either case, returned in
 * lower case); anything that format refuses is the default accent. The stacking level is read as digits only, as the
 * settings form stores it.
 */
class BannerSettings implements BannerSettingsInterface
{
    public const XML_PATH_LOOK = 'hryvinskyi_cookie_consent/banner/look';
    public const XML_PATH_LAYOUT = 'hryvinskyi_cookie_consent/banner/layout';
    public const XML_PATH_BAR_POSITION = 'hryvinskyi_cookie_consent/banner/position';
    public const XML_PATH_CORNER = 'hryvinskyi_cookie_consent/banner/corner';
    public const XML_PATH_SCHEME = 'hryvinskyi_cookie_consent/banner/scheme';
    public const XML_PATH_CORNERS = 'hryvinskyi_cookie_consent/banner/corners';
    public const XML_PATH_BUTTONS = 'hryvinskyi_cookie_consent/banner/buttons';
    public const XML_PATH_ACCENT = 'hryvinskyi_cookie_consent/banner/accent';
    public const XML_PATH_TRIGGER = 'hryvinskyi_cookie_consent/banner/trigger';
    public const XML_PATH_STACKING_LEVEL = 'hryvinskyi_cookie_consent/banner/z_index';

    public const DEFAULT_ACCENT = '#8c4a2b';
    public const DEFAULT_STACKING_LEVEL = 900;

    /** As many digits as the largest level has; a longer string is out of range without being read */
    private const MAX_LEVEL_DIGITS = 10;

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param HexColourFormatInterface $colourFormat
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly HexColourFormatInterface $colourFormat
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getLook(int $storeId): BannerLook
    {
        return BannerLook::tryFrom($this->stored(self::XML_PATH_LOOK, $storeId)) ?? BannerLook::Ink;
    }

    /**
     * @inheritDoc
     */
    public function getLayout(int $storeId): BannerLayout
    {
        return BannerLayout::tryFrom($this->stored(self::XML_PATH_LAYOUT, $storeId)) ?? BannerLayout::Box;
    }

    /**
     * @inheritDoc
     */
    public function getBarPosition(int $storeId): BarPosition
    {
        return BarPosition::tryFrom($this->stored(self::XML_PATH_BAR_POSITION, $storeId)) ?? BarPosition::Bottom;
    }

    /**
     * @inheritDoc
     */
    public function getCorner(int $storeId): BannerCorner
    {
        return BannerCorner::tryFrom($this->stored(self::XML_PATH_CORNER, $storeId)) ?? BannerCorner::End;
    }

    /**
     * @inheritDoc
     */
    public function getColourScheme(int $storeId): ColourScheme
    {
        return ColourScheme::tryFrom($this->stored(self::XML_PATH_SCHEME, $storeId)) ?? ColourScheme::Auto;
    }

    /**
     * @inheritDoc
     */
    public function getCorners(int $storeId): CornerShape
    {
        return CornerShape::tryFrom($this->stored(self::XML_PATH_CORNERS, $storeId)) ?? CornerShape::Soft;
    }

    /**
     * @inheritDoc
     */
    public function getButtons(int $storeId): ButtonStyle
    {
        return ButtonStyle::tryFrom($this->stored(self::XML_PATH_BUTTONS, $storeId)) ?? ButtonStyle::Ink;
    }

    /**
     * @inheritDoc
     */
    public function getAccent(int $storeId): string
    {
        return $this->colourFormat->normalize($this->stored(self::XML_PATH_ACCENT, $storeId)) ?? self::DEFAULT_ACCENT;
    }

    /**
     * @inheritDoc
     */
    public function getTrigger(int $storeId): SettingsTrigger
    {
        return SettingsTrigger::tryFrom($this->stored(self::XML_PATH_TRIGGER, $storeId)) ?? SettingsTrigger::Float;
    }

    /**
     * @inheritDoc
     */
    public function getStackingLevel(int $storeId): int
    {
        $level = trim($this->stored(self::XML_PATH_STACKING_LEVEL, $storeId));
        if ($level === ''
            || !ctype_digit($level)
            || strlen(ltrim($level, '0')) > self::MAX_LEVEL_DIGITS
            || (int) $level > StackingLevel::MAX_LEVEL
        ) {
            return self::DEFAULT_STACKING_LEVEL;
        }

        return (int) $level;
    }

    /**
     * The value stored for the store view as text; anything that is not text or a whole number reads as empty
     *
     * @param string $path
     * @param int $storeId
     * @return string
     */
    private function stored(string $path, int $storeId): string
    {
        $value = $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);

        return is_string($value) || is_int($value) ? (string) $value : '';
    }
}
