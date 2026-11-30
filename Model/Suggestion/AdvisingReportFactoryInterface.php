<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\AdvisingReportInterface;

/**
 * Creates the report an advising run ends with
 */
interface AdvisingReportFactoryInterface
{
    /**
     * A report
     *
     * @param int $observations how many observations the run looked at
     * @param int $suggestions how many suggestions it stored
     * @param string $stoppedBy one of the AdvisingReportInterface::STOPPED_* reasons
     * @param int $declared how many trackers it declared without a person
     * @return AdvisingReportInterface
     * @throws \InvalidArgumentException
     */
    public function create(
        int $observations,
        int $suggestions,
        string $stoppedBy,
        int $declared = 0
    ): AdvisingReportInterface;
}
