<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder;

use Hryvinskyi\CookieConsent\Model\Record\Recorder\DecisionField;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\WebapiRefusals;
use Magento\Framework\Webapi\Exception as WebapiException;
use Magento\Framework\Webapi\Rest\Response as RestResponse;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Each refusal is the platform's web API error with the status the browser acts on; only "retry later" sets a
 * header
 */
class WebapiRefusalsTest extends TestCase
{
    /**
     * @var RestResponse&MockObject
     */
    private RestResponse $response;

    protected function setUp(): void
    {
        $this->response = $this->createMock(RestResponse::class);
    }

    public function testNotManagedIsNotFound(): void
    {
        $this->response->expects(self::never())->method('setHeader');

        self::assertSame(404, $this->refusal(fn () => $this->refusals()->notManaged())->getHttpCode());
    }

    public function testAnInvalidFieldIsABadRequestThatNamesTheField(): void
    {
        $this->response->expects(self::never())->method('setHeader');

        $refusal = $this->refusal(fn () => $this->refusals()->invalidField(DecisionField::DecidedAt));

        self::assertSame(400, $refusal->getHttpCode());
        self::assertSame('The decision field "decidedAt" is not valid.', $refusal->getMessage());
    }

    public function testThrottledIsTooManyRequests(): void
    {
        $this->response->expects(self::never())->method('setHeader');

        self::assertSame(429, $this->refusal(fn () => $this->refusals()->throttled())->getHttpCode());
    }

    public function testRetryLaterIsServiceUnavailableWithTheSecondsInARetryAfterHeader(): void
    {
        $this->response->expects(self::once())->method('setHeader')->with('Retry-After', '300', true);

        self::assertSame(503, $this->refusal(fn () => $this->refusals()->retryLater(300))->getHttpCode());
    }

    public function testAConflictIsConflict(): void
    {
        $this->response->expects(self::never())->method('setHeader');

        self::assertSame(409, $this->refusal(fn () => $this->refusals()->conflict())->getHttpCode());
    }

    /**
     * The web API error the call throws
     *
     * @param callable(): mixed $call
     * @return WebapiException
     */
    private function refusal(callable $call): WebapiException
    {
        try {
            $call();
        } catch (WebapiException $e) {
            return $e;
        }
        self::fail('Nothing was refused.');
    }

    private function refusals(): WebapiRefusals
    {
        return new WebapiRefusals($this->response);
    }
}
