<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterface;
use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisingReport;

/**
 * Stands in for the generated factory of the report contract: keeps every array it was handed and builds the real
 * report from it
 *
 * Load it only after GeneratedSuggestionFactoryStandIn::standIn() ran.
 */
class RecordingAdvisingReportInterfaceFactory extends AdvisingReportInterfaceFactory
{
    /**
     * @var list<array<string, mixed>>
     */
    public array $created = [];

    public function __construct()
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data = []): AdvisingReportInterface
    {
        $this->created[] = $data;
        $observations = $data['observations'] ?? null;
        $suggestions = $data['suggestions'] ?? null;
        $stoppedBy = $data['stoppedBy'] ?? null;
        $declared = $data['declared'] ?? 0;

        return new AdvisingReport(
            is_int($observations) ? $observations : -1,
            is_int($suggestions) ? $suggestions : -1,
            is_string($stoppedBy) ? $stoppedBy : '',
            is_int($declared) ? $declared : -1
        );
    }
}
