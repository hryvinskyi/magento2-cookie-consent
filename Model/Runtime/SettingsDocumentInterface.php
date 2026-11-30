<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;

/**
 * The runtime's settings document of a store, version 1, as the storefront runtime's settings parser reads it
 *
 * A function of the store and of whether the request is a test request, which the page cache varies on: nothing
 * about a visitor, a session or a customer, nothing private. A test request's document names the test variant of
 * the consent cookie. Serialised so that it can be printed inside a script element.
 */
interface SettingsDocumentInterface
{
    /**
     * The document as tag-safe JSON
     *
     * @param int $storeId
     * @return string
     * @throws PolicyUnavailableException the store's policy cannot be built
     * @throws \Magento\Framework\Exception\LocalizedException a static file's address cannot be resolved
     * @throws \InvalidArgumentException the document cannot be serialised
     * @throws \RuntimeException the banner's wording needs a built-in phrase and the store's language cannot be entered
     */
    public function forStore(int $storeId): string;
}
