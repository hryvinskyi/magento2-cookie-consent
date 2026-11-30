<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Banner\Preview;

/**
 * Where the admin loads the banner preview's files from: the preview host, and the storefront's own banner module,
 * trigger module and stylesheet, which the admin serves from the module's shared view files
 */
interface PreviewAssetsInterface
{
    public const HOST = 'Hryvinskyi_CookieConsent::js/preview/banner-preview.js';
    public const BANNER = 'Hryvinskyi_CookieConsent::js/ui/banner.js';
    public const TRIGGER = 'Hryvinskyi_CookieConsent::js/ui/trigger.js';
    public const STYLES = 'Hryvinskyi_CookieConsent::css/cookie-consent.css';

    /**
     * The addresses of the four files, for the area, theme and locale of the request
     *
     * @return array{host: string, banner: string, trigger: string, styles: string}
     * @throws \Magento\Framework\Exception\LocalizedException a file cannot be resolved
     */
    public function addresses(): array;

    /**
     * The address of one view file of a module (`Vendor_Module::path/file`), for the request's area, theme and locale
     *
     * @param string $fileId
     * @return string
     * @throws \Magento\Framework\Exception\LocalizedException the file cannot be resolved
     */
    public function address(string $fileId): string;
}
