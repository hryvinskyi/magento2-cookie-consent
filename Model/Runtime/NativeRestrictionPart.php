<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Config\NativeSignalSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\Native\PlatformCookieInterface;

/**
 * The native signal: the part that keeps the platform's own cookie restriction cookie in step with the consent
 *
 * On the page of a store where this module is served (on for the store, or test mode on: the runtime script is
 * shared by every page of the store, a tester's included) and the platform's restriction mode is on, and where
 * some category is required. The platform's modules read that cookie as "the visitor allowed cookies", so the
 * part sets this website's key in it when every required category is allowed and removes the key otherwise.
 * The required categories are the merchant's choice; with none chosen they are every non-essential category the
 * store's policy holds, because the platform's cookie means everything is allowed and anything less must not set
 * it unless the merchant says so. A chosen code the policy no longer holds stays required, so the cookie is never
 * set. A store with nothing to require has no part.
 *
 * The slice carries the eight fields the browser's parser reads, all required, and only values it accepts: the
 * platform's cookie name, this store's website id, the restriction lifetime in seconds, and the path, domain,
 * `Secure` flag and `SameSite` value of the platform's own cookie script. A path or domain that parser would refuse
 * is thrown, and the part is left off the page, rather than printed.
 */
class NativeRestrictionPart implements RuntimePartInterface
{
    public const CODE = 'signal-native';
    public const FILE_ID = 'Hryvinskyi_CookieConsent::js/runtime/signal-native.js';

    /** A path the browser's parser accepts: a slash, then printable characters other than a semicolon */
    private const PATH = '#^/[\x21-\x3A\x3C-\x7E]*\z#';

    /** A domain the browser's parser accepts: letters, digits, dots and hyphens, with an optional leading dot */
    private const DOMAIN = '#^\.?[A-Za-z0-9.-]+\z#';

    /**
     * @param ConsentActivityInterface $activity
     * @param NativeSignalSettingsInterface $settings
     * @param StorefrontPolicyInterface $policies
     * @param PlatformCookieInterface $cookie
     */
    public function __construct(
        private readonly ConsentActivityInterface $activity,
        private readonly NativeSignalSettingsInterface $settings,
        private readonly StorefrontPolicyInterface $policies,
        private readonly PlatformCookieInterface $cookie
    ) {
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
    public function getFileId(): string
    {
        return self::FILE_ID;
    }

    /**
     * @inheritDoc
     *
     * @throws \Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException
     */
    public function isActive(int $storeId): bool
    {
        return $this->activity->isServed($storeId)
            && $this->settings->isRestrictionModeOn($storeId)
            && $this->required($storeId) !== [];
    }

    /**
     * @inheritDoc
     *
     * @return array{
     *     name: string, websiteId: int, lifetime: int, path: string, domain: string, secure: bool,
     *     sameSite: string, required: list<string>
     * }
     * @throws \Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException
     * @throws \UnexpectedValueException the store has nothing to require, or the platform's cookie path or domain
     *     is one the browser's parser refuses
     */
    public function config(int $storeId): array
    {
        $required = $this->required($storeId);
        if ($required === []) {
            throw new \UnexpectedValueException(
                'Store ' . $storeId . ' has no category to require for the native signal.'
            );
        }
        $path = $this->cookie->getPath();
        $domain = $this->cookie->getDomain();
        if (preg_match(self::PATH, $path) !== 1) {
            throw new \UnexpectedValueException(
                'The platform cookie path "' . $path . '" cannot be written by the native signal.'
            );
        }
        if ($domain !== '' && preg_match(self::DOMAIN, $domain) !== 1) {
            throw new \UnexpectedValueException(
                'The platform cookie domain "' . $domain . '" cannot be written by the native signal.'
            );
        }

        return [
            'name' => $this->cookie->getName(),
            'websiteId' => $this->cookie->getWebsiteId($storeId),
            'lifetime' => $this->settings->getRestrictionLifetime($storeId),
            'path' => $path,
            'domain' => $domain,
            'secure' => $this->cookie->isSecure(),
            'sameSite' => $this->cookie->getSameSite(),
            'required' => $required,
        ];
    }

    /**
     * The category codes that must all be allowed before the platform's cookie is set
     *
     * @param int $storeId
     * @return list<string>
     * @throws \Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException
     */
    private function required(int $storeId): array
    {
        $chosen = $this->settings->getCategoryCodes($storeId);
        if ($chosen !== []) {
            return $chosen;
        }

        $codes = [];
        foreach ($this->policies->forStore($storeId)->getCategories() as $category) {
            if (!$category->isEssential()) {
                $codes[] = $category->getCode();
            }
        }

        return $codes;
    }
}
