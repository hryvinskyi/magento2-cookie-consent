<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Plugin;

use Hryvinskyi\CookieConsent\Plugin\TestModeContext;
use Hryvinskyi\CookieConsent\Plugin\TestModeMarker;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Plugin\Fake\TestMarkerFake;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

/**
 * The page cache's flag is true only in a test request and, being false by default, adds nothing to an ordinary
 * visitor's vary data; the marker is kept in step as a response is sent, unless its headers have left already
 */
class TestModePluginsTest extends TestCase
{
    public function testAnOrdinaryRequestAddsNothingToTheVaryData(): void
    {
        $context = new HttpContext([], [], new Json());

        (new TestModeContext(new ConsentActivityFake(testMode: true), $context))
            ->beforeExecute($this->createStub(ActionInterface::class));

        self::assertFalse($context->getValue(TestModeContext::CONTEXT_KEY));
        self::assertSame([], $context->getData());
    }

    public function testATestRequestIsCachedApart(): void
    {
        $context = new HttpContext([], [], new Json());

        (new TestModeContext(new ConsentActivityFake(testMode: true, testRequest: true), $context))
            ->beforeExecute($this->createStub(ActionInterface::class));

        self::assertSame([TestModeContext::CONTEXT_KEY => true], $context->getData());
    }

    public function testTheMarkerIsAppliedBeforeAResponseIsSent(): void
    {
        $marker = new TestMarkerFake();
        $response = $this->createStub(HttpResponse::class);
        $response->method('headersSent')->willReturn(false);

        (new TestModeMarker($marker))->beforeSendResponse($response);

        self::assertSame(1, $marker->applied);
    }

    public function testAResponseWhoseHeadersLeftIsLeftAlone(): void
    {
        $marker = new TestMarkerFake();
        $response = $this->createStub(HttpResponse::class);
        $response->method('headersSent')->willReturn(true);

        (new TestModeMarker($marker))->beforeSendResponse($response);

        self::assertSame(0, $marker->applied);
    }
}
