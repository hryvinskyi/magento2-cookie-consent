<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Gate;

use Hryvinskyi\CookieConsent\Model\Gate\StoreBasePath;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The base path is the path of the store's base link address; an address without a path is the host's root, and
 * a store the store manager answers no store model for cannot be resolved
 */
class StoreBasePathTest extends TestCase
{
    #[DataProvider('addresses')]
    public function testItIsThePathOfTheStoresBaseLinkAddress(string $address, string $path): void
    {
        $store = $this->createMock(Store::class);
        $store->method('getBaseUrl')->with(UrlInterface::URL_TYPE_LINK)->willReturn($address);
        $stores = $this->createMock(StoreManagerInterface::class);
        $stores->method('getStore')->with(4)->willReturn($store);

        self::assertSame($path, (new StoreBasePath($stores))->forStore(4));
    }

    public function testAStoreWithoutAStoreModelCannotBeResolved(): void
    {
        $stores = $this->createMock(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($this->createMock(StoreInterface::class));

        $this->expectException(\LogicException::class);

        (new StoreBasePath($stores))->forStore(4);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function addresses(): array
    {
        return [
            'the host root' => ['https://shop.example/', '/'],
            'no path at all' => ['https://shop.example', '/'],
            'a store code' => ['https://shop.example/de/', '/de/'],
            'a sub-directory and a store code' => ['https://shop.example/shop/de/', '/shop/de/'],
            'the front controller' => ['http://localhost/index.php/', '/index.php/'],
            'a port' => ['http://localhost:8080/de/', '/de/'],
            'a query' => ['https://shop.example/de/?___store=de', '/de/'],
        ];
    }
}
