<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report;

use Hryvinskyi\CookieConsent\Model\Observation\Report\ReportField;
use Hryvinskyi\CookieConsent\Model\Observation\Report\WebapiReportRefusals;
use Magento\Framework\Webapi\Exception as WebapiException;
use PHPUnit\Framework\TestCase;

/**
 * Each refusal of a report is the platform's web API error with its status, naming a field at most
 */
class WebapiReportRefusalsTest extends TestCase
{
    public function testAnInvalidFieldIsABadRequestThatNamesTheField(): void
    {
        $refusal = $this->refusal(fn () => (new WebapiReportRefusals())->invalidField(ReportField::Storage));

        self::assertSame(400, $refusal->getHttpCode());
        self::assertSame('The observation field "storage" is not valid.', $refusal->getMessage());
    }

    public function testThrottledIsTooManyRequests(): void
    {
        $refusal = $this->refusal(fn () => (new WebapiReportRefusals())->throttled());

        self::assertSame(429, $refusal->getHttpCode());
        self::assertSame('Too many observations were sent. Try again later.', $refusal->getMessage());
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
}
