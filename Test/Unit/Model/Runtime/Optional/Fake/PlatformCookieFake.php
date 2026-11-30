<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional\Fake;

use Hryvinskyi\CookieConsent\Model\Runtime\Native\PlatformCookieInterface;

/**
 * The platform's restriction cookie spelled as given, the same for every store
 */
class PlatformCookieFake implements PlatformCookieInterface
{
    public function __construct(
        public string $path = '/',
        public string $domain = '.shop.example',
        public bool $secure = true,
        public int $websiteId = 1
    ) {
    }

    public function getName(): string
    {
        return 'user_allowed_save_cookie';
    }

    public function getWebsiteId(int $storeId): int
    {
        return $this->websiteId;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getDomain(): string
    {
        return $this->domain;
    }

    public function isSecure(): bool
    {
        return $this->secure;
    }

    public function getSameSite(): string
    {
        return 'Lax';
    }
}
