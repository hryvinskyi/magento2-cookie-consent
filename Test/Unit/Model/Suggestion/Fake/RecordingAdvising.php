<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterface;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisingInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisingReport;

/**
 * An advising run that records how it was called and answers the report the test sets
 */
class RecordingAdvising implements ObservationAdvisingInterface
{
    /**
     * @var list<array{0: string, 1: int, 2?: int}>
     */
    public array $calls = [];

    /**
     * @var AdvisingReportInterface
     */
    public AdvisingReportInterface $report;

    public function __construct(?AdvisingReportInterface $report = null)
    {
        $this->report = $report ?? new AdvisingReport(0, 0, AdvisingReportInterface::STOPPED_DONE);
    }

    public function adviseWaiting(int $limit, int $seconds): AdvisingReportInterface
    {
        $this->calls[] = ['waiting', $limit, $seconds];

        return $this->report;
    }

    public function adviseOne(int $observationId): AdvisingReportInterface
    {
        $this->calls[] = ['one', $observationId];

        return $this->report;
    }
}
