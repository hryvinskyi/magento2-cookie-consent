<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Admin;

use Hryvinskyi\CookieConsent\Model\Admin\Declaration\DeclarationLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedLinks;
use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrl;
use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;
use Hryvinskyi\CookieConsent\ViewModel\Admin\DeclarationPage;
use Hryvinskyi\CookieConsent\ViewModel\Admin\ObservedPage;
use Magento\Backend\Model\UrlInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Through the real container and the request's one backend URL builder: two admin pages' addresses built in one
 * request each carry the secret key of their own route, whatever the builder's key switch was left at before them,
 * and the switch is left as it was found for whatever builds an address after them
 */
#[AppArea('adminhtml'), AppIsolation(true)]
class KeyedAdminUrlTest extends TestCase
{
    private const DECLARATION = [
        'categories' => DeclarationLinks::CATEGORIES_ROUTE,
        'trackers' => DeclarationLinks::TRACKERS_ROUTE,
        'suggest' => DeclarationLinks::SUGGEST_ROUTE,
    ];

    private const OBSERVED = [
        'list' => ObservedLinks::LIST_ROUTE,
        'declare' => ObservedLinks::DECLARE_ROUTE,
        'suggest' => DeclarationLinks::SUGGEST_ROUTE,
    ];

    public function testThePortResolvesToTheKeyedBuilder(): void
    {
        self::assertInstanceOf(
            KeyedAdminUrl::class,
            Bootstrap::getObjectManager()->get(KeyedAdminUrlInterface::class)
        );
    }

    public function testTwoPagesBuiltWhileTheKeysAreOffCarryTheirKeysAndLeaveThemOff(): void
    {
        $url = $this->backendUrl();
        $url->turnOffSecretKey();

        [$declaration, $observed] = $this->twoPages();

        $this->assertKeyed($url, $declaration, self::DECLARATION);
        $this->assertKeyed($url, $observed, self::OBSERVED);
        self::assertFalse($url->useSecretKey(), 'The switch is off again, as the pages found it.');
    }

    public function testTwoPagesBuiltWhileTheKeysAreOnCarryTheirKeysAndLeaveThemOn(): void
    {
        $url = $this->backendUrl();
        $url->turnOnSecretKey();

        [$declaration, $observed] = $this->twoPages();

        $this->assertKeyed($url, $declaration, self::DECLARATION);
        $this->assertKeyed($url, $observed, self::OBSERVED);
        self::assertTrue($url->useSecretKey(), 'The switch is on, as the pages found it.');
    }

    /**
     * The request's one backend URL builder, on an admin that uses secret keys
     */
    private function backendUrl(): UrlInterface
    {
        $url = Bootstrap::getObjectManager()->get(UrlInterface::class);
        self::assertInstanceOf(UrlInterface::class, $url);
        $url->turnOnSecretKey();
        self::assertTrue($url->useSecretKey(), 'The admin of the test installation uses secret keys.');

        return $url;
    }

    /**
     * The addresses of the Declaration page's document, then of the Observed page's, in one request
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function twoPages(): array
    {
        $objectManager = Bootstrap::getObjectManager();
        $declaration = $objectManager->get(DeclarationPage::class);
        self::assertInstanceOf(DeclarationPage::class, $declaration);
        $observed = $objectManager->get(ObservedPage::class);
        self::assertInstanceOf(ObservedPage::class, $observed);

        return [$declaration->getUrls(), $observed->getUrls()];
    }

    /**
     * Each named address carries the secret key of its own route
     *
     * @param UrlInterface $url
     * @param array<string, mixed> $addresses
     * @param array<string, string> $routes
     */
    private function assertKeyed(UrlInterface $url, array $addresses, array $routes): void
    {
        foreach ($routes as $name => $route) {
            [$routeId, $controller, $action] = explode('/', $route);
            $address = $addresses[$name] ?? null;
            self::assertIsString($address, $name);
            self::assertStringContainsString(
                '/key/' . $url->getSecretKey($routeId, $controller, $action) . '/',
                $address,
                $name
            );
        }
    }
}
