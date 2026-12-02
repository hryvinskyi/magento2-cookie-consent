<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Model\Runtime\File\RuntimeFileInterface;
use Hryvinskyi\CookieConsent\Model\Store\StoreViewAddressInterface;
use Hryvinskyi\ThemeAssets\Api\AssetPathResolverInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Builds the runtime's addresses: the endpoints from the store's addresses, the static files from the asset repository
 *
 * The REST endpoints are StoreRestAddressInterface's, under the store's REST prefix. The declaration fragment's
 * address starts at the store's own base link address, as the platform gives it for the store, and names a store view
 * that shares its website's address with the store parameter, so it is answered for the store view the page was
 * rendered for. The static files' addresses are the asset repository's for the storefront's current design; the
 * file ids of the UI modules and of the stylesheet are stated here and nowhere else. The runtime file's address also
 * carries the static content version as its query.
 */
class RuntimeAddresses implements RuntimeAddressesInterface
{
    public const DECISIONS_PATH = 'V1/cookie-consent/decisions';
    public const OBSERVATIONS_PATH = 'V1/cookie-consent/observations';
    public const DECLARATION_PATH = 'cookie-consent/ui/declaration';

    /**
     * The UI modules the runtime imports on demand, by the name the settings document gives each
     *
     * `check` is in a test request's document only, where the storefront check's agent runs.
     */
    public const UI_MODULES = [
        'banner' => 'Hryvinskyi_CookieConsent::js/ui/banner.js',
        'preferences' => 'Hryvinskyi_CookieConsent::js/ui/preferences.js',
        'declaration' => 'Hryvinskyi_CookieConsent::js/ui/declaration.js',
        'embed' => 'Hryvinskyi_CookieConsent::js/ui/embed.js',
        'trigger' => 'Hryvinskyi_CookieConsent::js/ui/trigger.js',
        'check' => 'Hryvinskyi_CookieConsent::js/ui/check.js',
    ];

    /**
     * The stylesheet the runtime links on demand. Its name carries none of the words content blockers look for in
     * an address ("cookie-consent." is one), so a browser that blocks cookie notices still styles the banner.
     */
    public const STYLES = 'Hryvinskyi_CookieConsent::css/hcc.css';

    /** The query parameter of the runtime file's address that carries the static content version */
    private const VERSION_PARAM = 'v';

    private const AREA = ['area' => 'frontend'];

    /**
     * @param StoreManagerInterface $storeManager
     * @param StoreRestAddressInterface $restAddress
     * @param AssetPathResolverInterface $assets
     * @param ViewContextInterface $view
     * @param StoreViewAddressInterface $storeViews
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly StoreRestAddressInterface $restAddress,
        private readonly AssetPathResolverInterface $assets,
        private readonly ViewContextInterface $view,
        private readonly StoreViewAddressInterface $storeViews
    ) {
    }

    /**
     * @inheritDoc
     */
    public function endpoints(int $storeId): array
    {
        return [
            'decisions' => $this->restAddress->forRoute($storeId, self::DECISIONS_PATH),
            'observations' => $this->restAddress->forRoute($storeId, self::OBSERVATIONS_PATH),
            'declaration' => $this->storeViews->reach($storeId, $this->base($storeId) . self::DECLARATION_PATH),
        ];
    }

    /**
     * @inheritDoc
     */
    public function ui(): array
    {
        return [
            'modules' => [
                'banner' => $this->asset(self::UI_MODULES['banner']),
                'preferences' => $this->asset(self::UI_MODULES['preferences']),
                'declaration' => $this->asset(self::UI_MODULES['declaration']),
                'embed' => $this->asset(self::UI_MODULES['embed']),
                'trigger' => $this->asset(self::UI_MODULES['trigger']),
            ],
            'styles' => $this->asset(self::STYLES),
        ];
    }

    /**
     * @inheritDoc
     */
    public function script(): string
    {
        return $this->asset(RuntimeFileInterface::FILE_ID)
            . '?' . self::VERSION_PARAM . '=' . rawurlencode($this->view->getStaticVersion());
    }

    /**
     * The address of a static file under the current design
     *
     * @param string $fileId
     * @return string
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    private function asset(string $fileId): string
    {
        return $this->assets->createAsset($fileId, self::AREA)->getUrl();
    }

    /**
     * The store's base link address, ending in a slash
     *
     * @param int $storeId
     * @return string
     * @throws \LogicException the store cannot be resolved
     */
    private function base(int $storeId): string
    {
        $store = $this->storeManager->getStore($storeId);
        if (!$store instanceof Store) {
            throw new \LogicException('The store manager answered no store model for store ' . $storeId . '.');
        }

        return rtrim((string) $store->getBaseUrl(UrlInterface::URL_TYPE_LINK), '/') . '/';
    }
}
