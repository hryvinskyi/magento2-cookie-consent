<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Guard;

use Hryvinskyi\CookieConsent\Model\Guard\RequestPath;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\TestCase;

/**
 * The path reported with an undeclared cookie is the one the visitor asked for, before any rewrite
 */
class RequestPathTest extends TestCase
{
    public function testAnHttpRequestGivesItsOriginalPath(): void
    {
        $request = $this->createStub(HttpRequest::class);
        $request->method('getOriginalPathInfo')->willReturn('/women/tops.html');
        $request->method('getPathInfo')->willReturn('/catalog/category/view/id/12');

        self::assertSame('/women/tops.html', (new RequestPath($request))->current());
    }

    public function testARequestThatIsNotAnHttpRequestHasNoPath(): void
    {
        self::assertSame('', (new RequestPath($this->createStub(RequestInterface::class)))->current());
    }
}
