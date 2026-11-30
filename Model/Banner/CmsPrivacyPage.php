<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Banner;

use Magento\Cms\Api\GetPageByIdentifierInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlFactory;
use Magento\Store\Model\ScopeInterface;

/**
 * Builds the privacy policy address from the content page the store view's settings name
 *
 * The setting holds a page's URL key, or its URL key, `|` and its id where two pages share the key. The storefront
 * serves a URL key in a store view by the active page with that key shown in that store view, whichever page the
 * id names, so the id is dropped and the page is looked up by key for the store view, the way the storefront does.
 *
 * The address is built by a storefront URL builder of its own, scoped to the store view, so an admin request, a cron
 * run or another store's request gets the store view's own base address and store code. Whether it is secure comes
 * from the store view's settings, never from the request that asks, so the address is the same for every request.
 */
class CmsPrivacyPage implements PrivacyPageInterface
{
    public const XML_PATH_PAGE = 'hryvinskyi_cookie_consent/texts/privacy_page';

    private const XML_PATH_SECURE_IN_FRONTEND = 'web/secure/use_in_frontend';
    private const ID_SUFFIX = '/\|\d+\z/';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param GetPageByIdentifierInterface $pages
     * @param UrlFactory $storefrontUrls creates storefront URL builders, never the admin's
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly GetPageByIdentifierInterface $pages,
        private readonly UrlFactory $storefrontUrls
    ) {
    }

    /**
     * @inheritDoc
     */
    public function url(int $storeId): string
    {
        if ($storeId <= 0) {
            return '';
        }
        $stored = $this->scopeConfig->getValue(self::XML_PATH_PAGE, ScopeInterface::SCOPE_STORE, $storeId);
        $identifier = is_string($stored) ? (string) preg_replace(self::ID_SUFFIX, '', trim($stored)) : '';
        if ($identifier === '') {
            return '';
        }

        try {
            $page = $this->pages->execute($identifier, $storeId);
        } catch (NoSuchEntityException) {
            return '';
        }
        $pageKey = trim((string) $page->getIdentifier());
        if (!$page->isActive() || $pageKey === '') {
            return '';
        }

        return $this->storefrontUrls->create()->setScope($storeId)->getUrl(null, [
            '_direct' => $pageKey,
            '_nosid' => true,
            '_secure' => $this->scopeConfig->isSetFlag(
                self::XML_PATH_SECURE_IN_FRONTEND,
                ScopeInterface::SCOPE_STORE,
                $storeId
            ),
        ]);
    }
}
