<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview;

use Hryvinskyi\CookieConsent\Api\ConsentOverviewInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceBasis;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceBucketInterface;
use Hryvinskyi\CookieConsent\Api\Data\ChoiceOverviewInterface;
use Hryvinskyi\CookieConsent\Api\Data\StoreChoiceRowInterface;
use Hryvinskyi\CookieConsent\Api\VisitStatisticsInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Psr\Clock\ClockInterface;

/**
 * Answers the choices of the last 7, 30 or 90 UTC days, today included
 *
 * The period's length decides how its chart is cut, through the splitter configured for it; a length no splitter is
 * configured for is refused. The basis is decided once for the period, and every figure — the split, each bar, each
 * store view's row — is counted on it. "No choice" is worked out on each figure's own counts, so the bars' "No
 * choice" need not add up to the period's. The per-store-view rows are listed only when every store view is asked
 * for, and only for the storefront store views that have numbers in the period.
 *
 * @phpstan-import-type CountsOfChoices from ChoiceCountsInterface
 */
class ConsentOverview implements ConsentOverviewInterface
{
    private const DAY_FORMAT = 'Y-m-d';

    /**
     * @param ClockInterface $clock
     * @param StorefrontStoresInterface $stores
     * @param VisitStatisticsInterface $visits
     * @param ChoiceCountsInterface $counts
     * @param ChoiceSplits $splits
     * @param CategoryShares $categoryShares
     * @param OverviewValueFactoryInterface $values
     * @param array<int,BucketSplitterInterface> $splitters period length in days → how its chart is cut
     */
    public function __construct(
        private readonly ClockInterface $clock,
        private readonly StorefrontStoresInterface $stores,
        private readonly VisitStatisticsInterface $visits,
        private readonly ChoiceCountsInterface $counts,
        private readonly ChoiceSplits $splits,
        private readonly CategoryShares $categoryShares,
        private readonly OverviewValueFactoryInterface $values,
        private readonly array $splitters = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function choices(int $days, ?int $storeId = null): ChoiceOverviewInterface
    {
        $splitter = $this->splitters[$days] ?? throw new \InvalidArgumentException(sprintf(
            'The choices are shown over %s days, not %d.',
            implode(', ', array_keys($this->splitters)),
            $days
        ));
        if ($storeId !== null && !$this->stores->has($storeId)) {
            throw new \InvalidArgumentException(sprintf('Store view %d has no storefront.', $storeId));
        }

        $now = $this->clock->now()->getTimestamp();
        $lastDay = intdiv($now, PeriodDays::SECONDS_PER_DAY) * PeriodDays::SECONDS_PER_DAY;
        $firstDay = $lastDay - ($days - 1) * PeriodDays::SECONDS_PER_DAY;
        $from = $this->day($firstDay);
        $to = $this->day($lastDay);

        $basis = $this->visits->isCountedThroughout($from, $to) ? ChoiceBasis::Visits : ChoiceBasis::Decisions;
        $perDay = $this->counts->perDay($from, $to, $storeId);
        $total = $this->splits->sum(array_values($perDay));
        $base = $total['accept_all'] + $total['custom'] + $total['reject_all'];

        return $this->values->overview(
            $days,
            $from,
            $to,
            $storeId,
            $this->visits->countingSince(),
            $this->splits->of($basis, $total),
            $base,
            $this->categoryShares->of($this->counts->grants($from, $to, $storeId), $base),
            $this->buckets($basis, $splitter->split($firstDay, $lastDay), $perDay),
            $storeId === null ? $this->storeRows($basis, $from, $to) : []
        );
    }

    /**
     * The bars of the chart
     *
     * @param ChoiceBasis $basis
     * @param list<array{0:int,1:int}> $ranges each bucket's first and last day
     * @param array<string,CountsOfChoices> $perDay
     * @return list<ChoiceBucketInterface>
     */
    private function buckets(ChoiceBasis $basis, array $ranges, array $perDay): array
    {
        $buckets = [];
        foreach ($ranges as [$first, $last]) {
            $counts = [];
            for ($day = $first; $day <= $last; $day += PeriodDays::SECONDS_PER_DAY) {
                $counts[] = $perDay[$this->day($day)] ?? ChoiceCountsInterface::NONE;
            }
            $buckets[] = $this->values->bucket(
                $this->day($first),
                $this->day($last),
                $this->splits->of($basis, $this->splits->sum($counts))
            );
        }

        return $buckets;
    }

    /**
     * The row of each storefront store view with numbers in the period
     *
     * @param ChoiceBasis $basis
     * @param string $from
     * @param string $to
     * @return list<StoreChoiceRowInterface>
     */
    private function storeRows(ChoiceBasis $basis, string $from, string $to): array
    {
        $rows = [];
        foreach ($this->counts->perStore($from, $to) as $storeId => $counts) {
            if (!$this->stores->has($storeId)) {
                continue;
            }
            $split = $this->splits->of($basis, $counts);
            if ($split->hasNumbers() || $split->getPrivacySignal() > 0) {
                $rows[] = $this->values->storeRow($storeId, $split);
            }
        }

        return $rows;
    }

    /**
     * A UTC day written YYYY-MM-DD
     *
     * @param int $day unix seconds
     * @return string
     */
    private function day(int $day): string
    {
        return gmdate(self::DAY_FORMAT, $day);
    }
}
