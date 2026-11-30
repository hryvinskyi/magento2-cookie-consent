<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Model\Rule\Hit\WebapiHitRefusals;
use Magento\Framework\Webapi\Exception as WebapiException;
use PHPUnit\Framework\TestCase;

/**
 * Malformed hits are a bad request and too many reports are too many requests, each a web API error
 */
class WebapiHitRefusalsTest extends TestCase
{
    public function testMalformedHitsAreABadRequest(): void
    {
        $refusal = $this->refusal(fn () => (new WebapiHitRefusals())->invalidHits());

        self::assertSame(400, $refusal->getHttpCode());
        self::assertSame('The rule hits are not valid.', $refusal->getMessage());
    }

    public function testTooManyReportsAreTooManyRequests(): void
    {
        $refusal = $this->refusal(fn () => (new WebapiHitRefusals())->throttled());

        self::assertSame(429, $refusal->getHttpCode());
        self::assertSame('Too many rule hits were reported. Try again later.', $refusal->getMessage());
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
        } catch (WebapiException $refusal) {
            return $refusal;
        }
        self::fail('Nothing was refused.');
    }
}
