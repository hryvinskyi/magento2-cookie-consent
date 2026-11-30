<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Model\Request\TestModeRequestInterface;
use Hryvinskyi\CookieConsent\Model\Store\StoreViewAddressInterface;
use Hryvinskyi\ThemeAssets\Api\AssetPathResolverInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Builds the runtime's addresses from the store's base address and the asset repository
 *
 * Every address starts at the store's own base link address, as the platform gives it for the store; the static
 * files' addresses are the asset repository's for the storefront's current design. The file ids of the UI modules
 * and of the stylesheet are stated here and nowhere else. The runtime script's address, built for a test request,
 * ends in the test parameter as a path segment, which keeps the script's answer to a tester apart from an ordinary
 * visitor's in any cache keyed by the address, and makes the script's own request a test request too. The script's
 * and the declaration fragment's addresses name the store view with the store parameter when it shares its website's
 * address, so they are answered for the store view the page was rendered for, not the one a cookie or the website's
 * default would pick.
 */
class RuntimeAddresses implements RuntimeAddressesInterface
{
    public const DECISIONS_PATH = 'V1/cookie-consent/decisions';
    public const OBSERVATIONS_PATH = 'V1/cookie-consent/observations';
    public const DECLARATION_PATH = 'cookie-consent/ui/declaration';
    public const SCRIPT_PATH = 'cookie-consent/runtime/script';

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

    /** The stylesheet the runtime links on demand */
    public const STYLES = 'Hryvinskyi_CookieConsent::css/cookie-consent.css';

    private const REST = 'rest/';
    private const AREA = ['area' => 'frontend'];

    /**
     * @param StoreManagerInterface $storeManager
     * @param AssetPathResolverInterface $assets
     * @param ViewContextInterface $view
     * @param ConsentActivityInterface $activity
     * @param StoreViewAddressInterface $storeViews
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly AssetPathResolverInterface $assets,
        private readonly ViewContextInterface $view,
        private readonly ConsentActivityInterface $activity,
        private readonly StoreViewAddressInterface $storeViews
    ) {
    }

    /**
     * @inheritDoc
     */
    public function endpoints(int $storeId): array
    {
        $store = $this->store($storeId);
        $base = $this->base($store);
        $rest = $base . self::REST . rawurlencode((string) $store->getCode()) . '/';

        return [
            'decisions' => $rest . self::DECISIONS_PATH,
            'observations' => $rest . self::OBSERVATIONS_PATH,
            'declaration' => $this->storeViews->reach($storeId, $base . self::DECLARATION_PATH),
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
    public function script(int $storeId, string $fingerprint): string
    {
        $address = $this->base($this->store($storeId)) . self::SCRIPT_PATH
            . '/v/' . rawurlencode($this->view->getStaticVersion())
            . '/h/' . rawurlencode($fingerprint);

        return $this->storeViews->reach(
            $storeId,
            $this->activity->isTestRequest()
                ? $address . '/' . TestModeRequestInterface::PARAM . '/' . TestModeRequestInterface::ENTER
                : $address
        );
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
     * @param Store $store
     * @return string
     */
    private function base(Store $store): string
    {
        return rtrim((string) $store->getBaseUrl(UrlInterface::URL_TYPE_LINK), '/') . '/';
    }

    /**
     * The store model
     *
     * @param int $storeId
     * @return Store
     * @throws \LogicException
     */
    private function store(int $storeId): Store
    {
        $store = $this->storeManager->getStore($storeId);
        if (!$store instanceof Store) {
            throw new \LogicException('The store manager answered no store model for store ' . $storeId . '.');
        }

        return $store;
    }
}
