<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Model\Runtime\Native\PlatformCookie;
use Magento\Framework\Session\Config\ConfigInterface;
use Magento\Framework\Validator\Ip;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The platform's restriction cookie is spelled as the platform's own cookie script spells it: the session cookie's
 * path, domain and secure flag, the domain with a leading dot unless it is an address, and `SameSite=Lax`
 */
class NativeRestrictionPartPlatformCookieTest extends TestCase
{
    public function testItIsTheCookieThePlatformNamesWithSameSiteLax(): void
    {
        $cookie = $this->cookie('/', '', false);

        self::assertSame('user_allowed_save_cookie', $cookie->getName());
        self::assertSame('Lax', $cookie->getSameSite());
    }

    public function testTheKeyIsTheStoresWebsiteId(): void
    {
        $store = $this->createStub(StoreInterface::class);
        $store->method('getWebsiteId')->willReturn(3);
        $stores = $this->createMock(StoreManagerInterface::class);
        $stores->expects(self::once())->method('getStore')->with(7)->willReturn($store);

        self::assertSame(3, $this->cookie('/', '', false, $stores)->getWebsiteId(7));
    }

    public function testThePathAndTheSecureFlagAreTheSessionCookies(): void
    {
        self::assertSame('/index.php', $this->cookie('/index.php', '', true)->getPath());
        self::assertTrue($this->cookie('/', '', true)->isSecure());
        self::assertFalse($this->cookie('/', '', false)->isSecure());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function domains(): array
    {
        return [
            'none' => ['', ''],
            'a host' => ['shop.example', '.shop.example'],
            'a host with a leading dot' => ['.shop.example', '.shop.example'],
            'a single label' => ['localhost', '.localhost'],
            'an IPv4 address' => ['127.0.0.1', '127.0.0.1'],
            'an IPv6 address' => ['::1', '::1'],
        ];
    }

    #[DataProvider('domains')]
    public function testTheDomainGetsALeadingDotUnlessEmptyDottedOrAnAddress(string $session, string $expected): void
    {
        self::assertSame($expected, $this->cookie('/', $session, false)->getDomain());
    }

    private function cookie(
        string $path,
        string $domain,
        bool $secure,
        ?StoreManagerInterface $stores = null
    ): PlatformCookie {
        $session = $this->createStub(ConfigInterface::class);
        $session->method('getCookiePath')->willReturn($path);
        $session->method('getCookieDomain')->willReturn($domain);
        $session->method('getCookieSecure')->willReturn($secure);

        return new PlatformCookie($session, new Ip(), $stores ?? $this->createStub(StoreManagerInterface::class));
    }
}
