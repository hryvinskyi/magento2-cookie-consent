<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Visit;

use Hryvinskyi\CookieConsent\Model\Visit\WebapiVisitRefusals;
use Magento\Framework\Webapi\Exception as WebapiException;
use PHPUnit\Framework\TestCase;

/**
 * Each refusal of a visit report is the platform's web API error with its status, echoing nothing
 */
class WebapiVisitRefusalsTest extends TestCase
{
    public function testAnInvalidKindIsABadRequest(): void
    {
        $refusal = $this->refusal(fn () => (new WebapiVisitRefusals())->invalidKind());

        self::assertSame(400, $refusal->getHttpCode());
        self::assertSame('The visit kind is not valid.', $refusal->getMessage());
    }

    public function testThrottledIsTooManyRequests(): void
    {
        $refusal = $this->refusal(fn () => (new WebapiVisitRefusals())->throttled());

        self::assertSame(429, $refusal->getHttpCode());
        self::assertSame('Too many visits were reported. Try again later.', $refusal->getMessage());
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
