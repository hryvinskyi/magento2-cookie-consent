<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Gate;

use Hryvinskyi\CookieConsent\Model\Gate\PagePath;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The page's path is the request line's path as it was sent, up to its query: the sub-directory and the store code
 * kept, nothing decoded; a request that is not an HTTP request has none
 */
class PagePathTest extends TestCase
{
    #[DataProvider('addresses')]
    public function testThePathIsTheRequestLinesUpToItsQuery(string $address, string $path): void
    {
        $request = $this->createMock(HttpRequest::class);
        $request->method('getRequestUri')->willReturn($address);

        self::assertSame($path, (new PagePath($request))->current());
    }

    public function testARequestThatIsNotAnHttpRequestHasNoPath(): void
    {
        self::assertSame('', (new PagePath($this->createMock(RequestInterface::class)))->current());
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function addresses(): array
    {
        return [
            'a plain path' => ['/checkout/cart', '/checkout/cart'],
            'a query' => ['/de/checkout/cart?step=2&x=/y', '/de/checkout/cart'],
            'a fragment' => ['/shop/de/checkout#payment', '/shop/de/checkout'],
            'an encoded character' => ['/caf%C3%A9/menu?q=1', '/caf%C3%A9/menu'],
            'the root' => ['/', '/'],
            'an empty query' => ['/checkout?', '/checkout'],
        ];
    }
}
