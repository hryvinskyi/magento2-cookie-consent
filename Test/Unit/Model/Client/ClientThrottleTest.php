<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Client;

use Hryvinskyi\CookieConsent\Model\Client\ClientThrottle;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\FingerprintFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\RateLimiterFake;
use PHPUnit\Framework\TestCase;

/**
 * A request is counted for its caller first and for the store second, in windows of one minute, and a caller over
 * its own limit is not counted against the store
 */
class ClientThrottleTest extends TestCase
{
    private const STORE = 3;

    /**
     * @var RateLimiterFake
     */
    private RateLimiterFake $limiter;

    protected function setUp(): void
    {
        $this->limiter = new RateLimiterFake();
    }

    public function testTheCallerThenTheStoreAreCountedWithTheirOwnBucketsAndLimitsInAWindowOfAMinute(): void
    {
        self::assertTrue($this->admit());

        self::assertSame(
            [
                ['bucket' => 'report_client', 'subject' => 'client-subject', 'limit' => 5, 'window' => 60],
                ['bucket' => 'report_store', 'subject' => (string) self::STORE, 'limit' => 400, 'window' => 60],
            ],
            $this->limiter->hits
        );
    }

    public function testACallerOverItsLimitIsRefusedAndIsNotCountedAgainstTheStore(): void
    {
        $this->limiter->refusing = ['report_client'];

        self::assertFalse($this->admit());

        self::assertCount(1, $this->limiter->hits);
        self::assertSame('report_client', $this->limiter->hits[0]['bucket']);
    }

    public function testAStoreOverItsLimitRefusesACallerWhoWasWithinItsOwn(): void
    {
        $this->limiter->refusing = ['report_store'];

        self::assertFalse($this->admit());

        self::assertCount(2, $this->limiter->hits);
    }

    private function admit(): bool
    {
        $throttle = new ClientThrottle($this->limiter);

        return $throttle->admit(
            'report_client',
            'report_store',
            (new FingerprintFake())->current(),
            self::STORE,
            5,
            400
        );
    }
}
