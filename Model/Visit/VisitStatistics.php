<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Visit;

use Hryvinskyi\CookieConsent\Api\VisitStatisticsInterface;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Milestone\MilestonesInterface;
use Hryvinskyi\CookieConsent\Model\Statistics\DayRangeInterface;

/**
 * Answers the visit counts over a range of days, checked before anything is read, and whether counting covered it
 *
 * Counting covers a range when the setting is on and the moment it was switched on, kept as a milestone, lies no
 * later than 00:00 UTC of the range's first day. A visit counted on the day counting started is not enough: that
 * day began before counting did, so its count is short.
 */
class VisitStatistics implements VisitStatisticsInterface
{
    /**
     * @param VisitSettingsInterface $settings
     * @param MilestonesInterface $milestones
     * @param DayRangeInterface $range
     * @param VisitRowsInterface $rows
     */
    public function __construct(
        private readonly VisitSettingsInterface $settings,
        private readonly MilestonesInterface $milestones,
        private readonly DayRangeInterface $range,
        private readonly VisitRowsInterface $rows
    ) {
    }

    /**
     * @inheritDoc
     */
    public function countingSince(): ?int
    {
        return $this->settings->isCounting()
            ? $this->milestones->get(VisitSettingsInterface::COUNTING_SINCE)
            : null;
    }

    /**
     * @inheritDoc
     */
    public function isCountedThroughout(string $from, string $to): bool
    {
        $this->range->check($from, $to);
        $since = $this->countingSince();

        return $since !== null && $since <= $this->range->start($from);
    }

    /**
     * @inheritDoc
     */
    public function visitsPerDay(string $from, string $to, ?int $storeId = null): array
    {
        $this->range->check($from, $to);

        $byDay = [];
        foreach ($this->rows->perDay($from, $to, $storeId) as $row) {
            $byDay[$row['day']][$row['kind']] = $row['visits'];
        }

        return $byDay;
    }

    /**
     * @inheritDoc
     */
    public function visitsPerStore(string $from, string $to): array
    {
        $this->range->check($from, $to);

        $byStore = [];
        foreach ($this->rows->perStore($from, $to) as $row) {
            $byStore[$row['store_id']][$row['kind']] = $row['visits'];
        }

        return $byStore;
    }
}
