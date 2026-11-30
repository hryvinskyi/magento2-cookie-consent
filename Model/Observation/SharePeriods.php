<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Api\VisitStatisticsInterface;
use Psr\Clock\ClockInterface;

/**
 * The period a reader of the sightings looks at, and the whole its shares are taken of
 *
 * A period is a number of UTC days up to and including today. Its basis is the visits of those days when visits were
 * counted all of them, and otherwise the browser sessions that reported anything on them; only the basis chosen is
 * read.
 *
 * @phpstan-import-type Whole from SightingShare
 * @phpstan-type SharePeriod array{from: string, to: string, basis: ShareBasis, whole: int}
 */
class SharePeriods
{
    private const DAY_FORMAT = 'Y-m-d';
    private const SECONDS_PER_DAY = 86400;

    /**
     * @param ClockInterface $clock
     * @param VisitStatisticsInterface $visits
     * @param SightingRowsInterface $rows
     * @param SightingShare $shares
     */
    public function __construct(
        private readonly ClockInterface $clock,
        private readonly VisitStatisticsInterface $visits,
        private readonly SightingRowsInterface $rows,
        private readonly SightingShare $shares
    ) {
    }

    /**
     * The last days up to and including today, with the basis of their shares
     *
     * @param int $days 1 or more
     * @return SharePeriod
     * @throws \InvalidArgumentException when the days are fewer than one
     */
    public function lastDays(int $days): array
    {
        if ($days < 1) {
            throw new \InvalidArgumentException('A period of sightings spans at least one day.');
        }
        $now = $this->clock->now()->getTimestamp();
        $from = gmdate(self::DAY_FORMAT, $now - ($days - 1) * self::SECONDS_PER_DAY);
        $to = gmdate(self::DAY_FORMAT, $now);
        $counted = $this->visits->isCountedThroughout($from, $to);
        $whole = $this->shares->whole(
            $counted,
            $counted ? $this->visitsOf($from, $to) : 0,
            $counted ? 0 : $this->rows->reports($from, $to)
        );

        return ['from' => $from, 'to' => $to, 'basis' => $whole['basis'], 'whole' => $whole['whole']];
    }

    /**
     * Every visit of the days, of every store view and kind
     *
     * @param string $from
     * @param string $to
     * @return int
     */
    private function visitsOf(string $from, string $to): int
    {
        $visits = 0;
        foreach ($this->visits->visitsPerDay($from, $to) as $kinds) {
            $visits += array_sum($kinds);
        }

        return $visits;
    }
}
