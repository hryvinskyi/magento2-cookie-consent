<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Hryvinskyi\ConfigurationFields\Api\HexColourFormatInterface;
use Hryvinskyi\CookieConsent\Api\BannerColoursInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the banner's own colours of a store view from the configuration, through the colour format a save keeps
 *
 * A stored colour is handed on in that form, so ` #ABCDEF ` reads `#abcdef`; a value the format refuses, and a
 * setting with nothing stored, read as empty.
 */
class BannerColours implements BannerColoursInterface
{
    public const XML_PATH_BACKGROUND = 'hryvinskyi_cookie_consent/banner/background';
    public const XML_PATH_TEXT = 'hryvinskyi_cookie_consent/banner/text';
    public const XML_PATH_BUTTON_TEXT = 'hryvinskyi_cookie_consent/banner/button_text';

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
    public function getBackground(int $storeId): string
    {
        return $this->colour(self::XML_PATH_BACKGROUND, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getText(int $storeId): string
    {
        return $this->colour(self::XML_PATH_TEXT, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getButtonText(int $storeId): string
    {
        return $this->colour(self::XML_PATH_BUTTON_TEXT, $storeId);
    }

    /**
     * The colour stored for the store view in the kept form, or empty when it holds none
     *
     * @param string $path
     * @param int $storeId
     * @return string
     */
    private function colour(string $path, int $storeId): string
    {
        $value = $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);

        return is_string($value) ? $this->colourFormat->normalize($value) ?? '' : '';
    }
}
