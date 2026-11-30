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
 * The bounded work of one advising run, done while the run holds its lock
 */
interface AdvisingPassInterface
{
    /**
     * Ask every due advisor about the due waiting observations, best first, within the bounds
     *
     * @param int $limit how many observations to look at, at most
     * @param int $seconds how long advisors may be called; checked before each call
     * @param int|null $observationId only this observation; null for every due one
     * @return AdvisingReportInterface never AdvisingReportInterface::STOPPED_BUSY
     */
    public function run(int $limit, int $seconds, ?int $observationId): AdvisingReportInterface;
}
