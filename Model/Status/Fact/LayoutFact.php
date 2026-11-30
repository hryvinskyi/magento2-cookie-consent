<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status\Fact;

use Hryvinskyi\CookieConsent\Api\BannerSettingsInterface;
use Hryvinskyi\CookieConsent\Api\Data\ColourScheme;
use Hryvinskyi\CookieConsent\Api\StatusFactFactoryInterface;
use Hryvinskyi\CookieConsent\Api\StatusFactProviderInterface;
use Hryvinskyi\CookieConsent\Model\Config\Source\BannerLayouts;
use Magento\Framework\Phrase;

/**
 * Where the banner sits and its colour scheme: "Corner box, light"
 *
 * The layout is worded as the settings word it. For every store view at once, the default scope's look is shown.
 */
class LayoutFact implements StatusFactProviderInterface
{
    public const CODE = 'layout';

    /** The store whose settings are the default scope's */
    private const DEFAULT_STORE_ID = 0;

    /**
     * @param BannerSettingsInterface $settings
     * @param BannerLayouts $layouts
     * @param StatusFactFactoryInterface $facts
     */
    public function __construct(
        private readonly BannerSettingsInterface $settings,
        private readonly BannerLayouts $layouts,
        private readonly StatusFactFactoryInterface $facts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function facts(?int $storeId): array
    {
        $store = $storeId ?? self::DEFAULT_STORE_ID;
        $value = __(
            '%1, %2',
            $this->layouts->label($this->settings->getLayout($store)),
            $this->scheme($this->settings->getColourScheme($store))
        );

        return [$this->facts->create(self::CODE, (string) __('Layout'), (string) $value)];
    }

    /**
     * The colour scheme as the second half of the fact
     *
     * @param ColourScheme $scheme
     * @return Phrase
     */
    private function scheme(ColourScheme $scheme): Phrase
    {
        return match ($scheme) {
            ColourScheme::Light => __('light'),
            ColourScheme::Dark => __('dark'),
            ColourScheme::Auto => __('follows the device'),
        };
    }
}
