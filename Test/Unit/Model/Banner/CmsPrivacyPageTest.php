<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Banner;

use Hryvinskyi\CookieConsent\Model\Banner\CmsPrivacyPage;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PageLookupFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\UrlFactoryFake;
use Magento\Cms\Api\Data\PageInterface;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;

/**
 * The privacy address is the store view's storefront address of the page its settings name, looked up by URL key
 * for that store view; no page, a missing page or one switched off is no address
 */
class CmsPrivacyPageTest extends TestCase
{
    private const STORE = 7;

    /**
     * @var PageLookupFake|null
     */
    private ?PageLookupFake $pages = null;

    /**
     * @var list<array{0: string, 1: mixed}>
     */
    private array $urlCalls = [];

    public function testThePageIsAddressedOnTheStoreViewsStorefront(): void
    {
        $privacy = $this->privacyPage(
            ['privacy-policy', true],
            [CmsPrivacyPage::XML_PATH_PAGE => 'privacy-policy', 'web/secure/use_in_frontend' => '1']
        );

        self::assertSame('https://shop.example/de/privacy-policy', $privacy->url(self::STORE));
        self::assertSame([['privacy-policy', self::STORE]], $this->lookups());
        self::assertSame(
            [
                ['setScope', self::STORE],
                ['getUrl', [null, ['_direct' => 'privacy-policy', '_nosid' => true, '_secure' => true]]],
            ],
            $this->urlCalls
        );
    }

    public function testAnInsecureStorefrontGetsAnInsecureAddressWhoeverAsks(): void
    {
        $privacy = $this->privacyPage(['privacy-policy', true], [CmsPrivacyPage::XML_PATH_PAGE => 'privacy-policy']);

        $privacy->url(self::STORE);

        self::assertSame(
            ['getUrl', [null, ['_direct' => 'privacy-policy', '_nosid' => true, '_secure' => false]]],
            $this->urlCalls[1]
        );
    }

    public function testAKeyStoredWithThePagesIdIsLookedUpByItsKey(): void
    {
        $privacy = $this->privacyPage(['privacy-policy', true], [CmsPrivacyPage::XML_PATH_PAGE => 'privacy-policy|12']);

        self::assertSame('https://shop.example/de/privacy-policy', $privacy->url(self::STORE));
        self::assertSame([['privacy-policy', self::STORE]], $this->lookups());
    }

    public function testNoPageNamedIsNoAddressAndNothingIsLookedUp(): void
    {
        foreach ([null, '', '   ', ['privacy-policy']] as $stored) {
            $privacy = $this->privacyPage(['privacy-policy', true], [CmsPrivacyPage::XML_PATH_PAGE => $stored]);

            self::assertSame('', $privacy->url(self::STORE));
            self::assertSame([], $this->lookups());
        }
        self::assertSame([], $this->urlCalls);
    }

    public function testTheAdminStoreHasNoAddress(): void
    {
        $privacy = $this->privacyPage(['privacy-policy', true], [CmsPrivacyPage::XML_PATH_PAGE => 'privacy-policy']);

        self::assertSame('', $privacy->url(0));
        self::assertSame([], $this->lookups());
    }

    public function testAPageTheStoreViewDoesNotShowIsNoAddress(): void
    {
        $privacy = $this->privacyPage(null, [CmsPrivacyPage::XML_PATH_PAGE => 'privacy-policy']);

        self::assertSame('', $privacy->url(self::STORE));
        self::assertSame([], $this->urlCalls);
    }

    public function testAPageSwitchedOffIsNoAddress(): void
    {
        $privacy = $this->privacyPage(['privacy-policy', false], [CmsPrivacyPage::XML_PATH_PAGE => 'privacy-policy']);

        self::assertSame('', $privacy->url(self::STORE));
        self::assertSame([], $this->urlCalls);
    }

    /**
     * A privacy page over a page lookup that finds the given page, or none, and a recording storefront URL builder
     *
     * @param array{0: string, 1: bool}|null $page the found page's URL key and whether it is active; null for none
     * @param array<string, mixed> $config
     * @return CmsPrivacyPage
     */
    private function privacyPage(?array $page, array $config): CmsPrivacyPage
    {
        $found = null;
        if ($page !== null) {
            $found = $this->createStub(PageInterface::class);
            $found->method('getIdentifier')->willReturn($page[0]);
            $found->method('isActive')->willReturn($page[1]);
        }
        $this->pages = new PageLookupFake($found);

        $calls = &$this->urlCalls;
        $url = $this->createStub(UrlInterface::class);
        $url->method('setScope')->willReturnCallback(function (mixed $scope) use (&$calls, &$url): UrlInterface {
            $calls[] = ['setScope', $scope];

            return $url;
        });
        $url->method('getUrl')->willReturnCallback(function (mixed $route, mixed $params) use (&$calls): string {
            $calls[] = ['getUrl', [$route, $params]];

            return 'https://shop.example/de/privacy-policy';
        });

        return new CmsPrivacyPage(new ScopeConfigFake($config), $this->pages, new UrlFactoryFake($url));
    }

    /**
     * The lookups the last privacy page made
     *
     * @return list<array{0: string, 1: int}>
     */
    private function lookups(): array
    {
        return $this->pages->lookups ?? [];
    }
}
