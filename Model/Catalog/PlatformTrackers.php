<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\KnownTrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\KnownTrackerSourceInterface;

/**
 * The cookies and browser storage keys the platform's own modules write on a storefront, and only those
 *
 * The store sets every one of them, so the store is their provider: the declaration names it as each store view
 * goes by.
 *
 * An item a third party writes is not here, even when its module ships with the platform: it belongs to that
 * vendor's catalogue or to the inbox. Each entry is `necessary` when the store cannot work without it — and
 * required when losing it breaks a flow or a security check — or `preferences` when it only remembers a choice or a
 * convenience. The session cookie is not an entry: its name is a setting, and the cookie guard exempts the
 * session's own name by itself. The admin's cookies are not here either: no visitor is asked about them.
 */
class PlatformTrackers implements KnownTrackerSourceInterface
{
    private const CODE = 'magento';
    private const LABEL = 'Magento';
    private const PROVIDER = TrackerInterface::PROVIDER_STORE;
    private const NECESSARY = KnownTrackerInterface::ESSENTIAL_CATEGORY_CODE;
    private const PREFERENCES = 'preferences';

    /**
     * The entries: pattern, storage kind, category code, required, purpose phrase, retention phrase
     *
     * @var list<array{0: string, 1: StorageKind, 2: string, 3: bool, 4: string, 5: string}>
     */
    private const TRACKERS = [
        [
            'form_key',
            StorageKind::Cookie,
            self::NECESSARY,
            true,
            'Protects forms against forged requests.',
            '1 day',
        ],
        [
            'private_content_version',
            StorageKind::Cookie,
            self::NECESSARY,
            true,
            'Tells the page when your cart, account and other personal content must be loaded again.',
            '10 years',
        ],
        [
            'mage-messages',
            StorageKind::Cookie,
            self::NECESSARY,
            true,
            'Carries the messages the store shows you after an action, such as adding a product to the cart.',
            'Until the message is shown',
        ],
        [
            'store',
            StorageKind::Cookie,
            self::NECESSARY,
            true,
            'Remembers the store view you switched to.',
            '1 year',
        ],
        [
            'X-Magento-Vary',
            StorageKind::Cookie,
            self::NECESSARY,
            true,
            'Makes the cached pages match your store view, currency and customer group.',
            'Same as the session',
        ],
        [
            'section_data_ids',
            StorageKind::Cookie,
            self::NECESSARY,
            true,
            'Tells the page which parts of your personal content are out of date.',
            'Same as the session',
        ],
        [
            'section_data_clean',
            StorageKind::Cookie,
            self::NECESSARY,
            true,
            'Reloads your personal content after you switch store views.',
            '15 seconds',
        ],
        [
            'mage-cache-sessid',
            StorageKind::Cookie,
            self::NECESSARY,
            true,
            'Clears the personal content kept in your browser when your session ends.',
            'Same as the session',
        ],
        [
            'mage-customer-login',
            StorageKind::Cookie,
            self::NECESSARY,
            true,
            'Clears the personal content kept in your browser when you sign in or out.',
            'Same as the session',
        ],
        [
            'persistent_shopping_cart',
            StorageKind::Cookie,
            self::NECESSARY,
            false,
            'Keeps your cart and recognizes you when you asked to be remembered.',
            '1 year',
        ],
        [
            'guest-view',
            StorageKind::Cookie,
            self::NECESSARY,
            true,
            'Lets you view an order you placed without an account.',
            'Session',
        ],
        [
            'login_redirect',
            StorageKind::Cookie,
            self::NECESSARY,
            true,
            'Takes you back to the checkout after you sign in.',
            '1 hour',
        ],
        [
            'user_allowed_save_cookie',
            StorageKind::Cookie,
            self::NECESSARY,
            true,
            'Records that you allowed the store to save cookies.',
            '1 year',
        ],
        [
            'stf',
            StorageKind::Cookie,
            self::NECESSARY,
            false,
            'Limits how often products can be sent to a friend.',
            'Session',
        ],
        [
            'storage_test',
            StorageKind::LocalStorage,
            self::NECESSARY,
            true,
            'Checks that your browser can store data.',
            'Removed at once',
        ],
        [
            'mage-cache-timeout',
            StorageKind::LocalStorage,
            self::NECESSARY,
            true,
            'Records when the personal content kept in your browser expires.',
            'Persistent',
        ],
        [
            'mage-customer-login',
            StorageKind::LocalStorage,
            self::NECESSARY,
            true,
            'Clears the personal content kept in your browser when you sign in or out.',
            'Persistent',
        ],
    ];

    /**
     * The names the platform's namespace storage keeps: name, category code, required, purpose phrase
     *
     * The storefront's storage library writes a namespace under its name into local storage, session storage and a
     * cookie at once, so each name is one entry for each of the stores in NAMESPACE_STORES.
     *
     * @var list<array{0: string, 1: string, 2: bool, 3: string}>
     */
    private const NAMESPACES = [
        [
            'mage-cache-storage',
            self::NECESSARY,
            true,
            'Keeps your cart, account and other personal content in your browser.',
        ],
        [
            'mage-cache-storage-section-invalidation',
            self::NECESSARY,
            true,
            'Marks which parts of your personal content must be loaded again.',
        ],
        [
            'product_data_storage',
            self::PREFERENCES,
            false,
            'Keeps the details of products you viewed or compared, to show them again.',
        ],
        [
            'recently_viewed_product',
            self::PREFERENCES,
            false,
            'Remembers the products you viewed recently.',
        ],
        [
            'recently_viewed_product_previous',
            self::PREFERENCES,
            false,
            'Keeps the previous list of products you viewed recently.',
        ],
        [
            'recently_compared_product',
            self::PREFERENCES,
            false,
            'Remembers the products you added to the comparison.',
        ],
        [
            'recently_compared_product_previous',
            self::PREFERENCES,
            false,
            'Keeps the previous list of products you compared.',
        ],
    ];

    /**
     * The stores a namespace is written to, each with how long it keeps the name
     *
     * The cookie is written with the platform's cookie lifetime, the same as the session's.
     *
     * @var list<array{0: StorageKind, 1: string}>
     */
    private const NAMESPACE_STORES = [
        [StorageKind::LocalStorage, 'Persistent'],
        [StorageKind::SessionStorage, 'Session'],
        [StorageKind::Cookie, 'Same as the session'],
    ];

    /**
     * @param KnownTrackerFactoryInterface $factory
     */
    public function __construct(private readonly KnownTrackerFactoryInterface $factory)
    {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return self::LABEL;
    }

    /**
     * @inheritDoc
     */
    public function trackers(): array
    {
        $entries = [];
        foreach (self::TRACKERS as [$pattern, $kind, $categoryCode, $required, $purpose, $retention]) {
            $entries[] = $this->factory->create(
                $pattern,
                $kind,
                $categoryCode,
                self::PROVIDER,
                '',
                $purpose,
                $retention,
                $required
            );
        }
        foreach (self::NAMESPACES as [$name, $categoryCode, $required, $purpose]) {
            foreach (self::NAMESPACE_STORES as [$kind, $retention]) {
                $entries[] = $this->factory->create(
                    $name,
                    $kind,
                    $categoryCode,
                    self::PROVIDER,
                    '',
                    $purpose,
                    $retention,
                    $required
                );
            }
        }

        return $entries;
    }
}
