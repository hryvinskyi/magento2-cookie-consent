<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\RuleActivityInterface;
use Hryvinskyi\CookieConsent\Api\VisitStatisticsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\SightingShare;
use Psr\Clock\ClockInterface;

/**
 * The days a reader of the rule hits looks at, and the whole a rule's hits are a share of
 *
 * A period is a number of UTC days up to and including today; the stale window is the last
 * {@see RuleActivityInterface::STALE_DAYS} of them, whatever the period. The basis of the shares is the visits of
 * the period when visits were counted all of it, and otherwise the sessions that sent a hit report in it; the visits
 * are read only when they are the basis.
 *
 * @phpstan-import-type Whole from SightingShare
 * @phpstan-type HitPeriod array{from: string, to: string, staleFrom: string, now: int}
 */
class HitPeriods
{
    private const DAY_FORMAT = 'Y-m-d';
    private const SECONDS_PER_DAY = 86400;

    /**
     * @param ClockInterface $clock
     * @param VisitStatisticsInterface $visits
     * @param SightingShare $shares
     */
    public function __construct(
        private readonly ClockInterface $clock,
        private readonly VisitStatisticsInterface $visits,
        private readonly SightingShare $shares
    ) {
    }

    /**
     * The last days up to and including today, and the first day of the stale window
     *
     * @param int $days 1 or more
     * @return HitPeriod
     */
    public function lastDays(int $days): array
    {
        $now = $this->clock->now()->getTimestamp();

        return [
            'from' => $this->daysBack($now, max(1, $days)),
            'to' => gmdate(self::DAY_FORMAT, $now),
            'staleFrom' => $this->daysBack($now, RuleActivityInterface::STALE_DAYS),
            'now' => $now,
        ];
    }

    /**
     * The basis of the period's shares and its size
     *
     * @param HitPeriod $period
     * @param int $reports the sessions that sent a hit report in the period
     * @return Whole
     */
    public function whole(array $period, int $reports): array
    {
        $counted = $this->visits->isCountedThroughout($period['from'], $period['to']);

        return $this->shares->whole(
            $counted,
            $counted ? $this->visitsOf($period['from'], $period['to']) : 0,
            $counted ? 0 : $reports
        );
    }

    /**
     * The hits as a share of the whole, from 0 to 1
     *
     * @param int $hits
     * @param int $whole
     * @return float
     */
    public function share(int $hits, int $whole): float
    {
        return $this->shares->share($hits, $whole);
    }

    /**
     * The first of the given number of days that end today
     *
     * @param int $now
     * @param int $days
     * @return string
     */
    private function daysBack(int $now, int $days): string
    {
        return gmdate(self::DAY_FORMAT, $now - ($days - 1) * self::SECONDS_PER_DAY);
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
