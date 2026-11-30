<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisingReport;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisingReportFactoryInterface;

/**
 * Builds the real report, as the container's factory would
 */
class AdvisingReportFactoryFake implements AdvisingReportFactoryInterface
{
    public function create(
        int $observations,
        int $suggestions,
        string $stoppedBy,
        int $declared = 0
    ): AdvisingReportInterface {
        return new AdvisingReport($observations, $suggestions, $stoppedBy, $declared);
    }
}
