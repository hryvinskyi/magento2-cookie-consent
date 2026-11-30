<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Native;

use Magento\Cookie\Helper\Cookie;
use Magento\Framework\Session\Config\ConfigInterface;
use Magento\Framework\Validator\ValidatorInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The attributes of the platform's restriction cookie, taken from the session cookie settings the way the block that
 * feeds the platform's storefront cookie script takes them
 *
 * Path, domain and `Secure` are the session cookie's: its configured path and domain, falling back on the base path
 * and host of the request that renders the page, and `Secure` only when the store's secure and ordinary base
 * addresses are the same and the request is secure. A domain that is not an IP address gets a leading dot. The page
 * cache keys a page on the whole address, so the values a host or scheme yields are printed only into that host's
 * and scheme's page, as the platform's own script settings are. `SameSite` is `Lax`, as the platform's script
 * writes it.
 */
class PlatformCookie implements PlatformCookieInterface
{
    private const SAME_SITE = 'Lax';

    /**
     * @param ConfigInterface $session
     * @param ValidatorInterface $ipValidator
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        private readonly ConfigInterface $session,
        private readonly ValidatorInterface $ipValidator,
        private readonly StoreManagerInterface $stores
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return Cookie::IS_USER_ALLOWED_SAVE_COOKIE;
    }

    /**
     * @inheritDoc
     */
    public function getWebsiteId(int $storeId): int
    {
        return (int) $this->stores->getStore($storeId)->getWebsiteId();
    }

    /**
     * @inheritDoc
     */
    public function getPath(): string
    {
        return (string) $this->session->getCookiePath();
    }

    /**
     * @inheritDoc
     */
    public function getDomain(): string
    {
        $domain = (string) $this->session->getCookieDomain();
        if ($domain === '' || $domain[0] === '.' || $this->ipValidator->isValid($domain)) {
            return $domain;
        }

        return '.' . $domain;
    }

    /**
     * @inheritDoc
     */
    public function isSecure(): bool
    {
        return (bool) $this->session->getCookieSecure();
    }

    /**
     * @inheritDoc
     */
    public function getSameSite(): string
    {
        return self::SAME_SITE;
    }
}
