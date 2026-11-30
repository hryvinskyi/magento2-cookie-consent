<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview;

use Hryvinskyi\CookieConsent\Api\ConsentStatisticsInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\VisitKind;
use Hryvinskyi\CookieConsent\Api\VisitStatisticsInterface;
use Hryvinskyi\CookieConsent\Model\Statistics\StatisticsRowsInterface;

/**
 * Reads the choice counts from the decision statistics and the visit counts
 *
 * A method the figures do not use — a withdrawal, or one a later version adds — is left out, and so is every visit
 * kind but the asked one. Per store view, the decisions come from one grouped query and the visits from one.
 *
 * @phpstan-import-type CountsOfChoices from ChoiceCountsInterface
 */
class ChoiceCounts implements ChoiceCountsInterface
{
    /**
     * Each decision method the figures use, by its {@see DecisionMethod} value → the count it adds to
     *
     * @var array<string, 'accept_all'|'custom'|'reject_all'|'signal'>
     */
    private const COUNTED_METHODS = [
        'accept_all' => 'accept_all',
        'custom' => 'custom',
        'reject_all' => 'reject_all',
        'gpc' => 'signal',
    ];

    /**
     * @param ConsentStatisticsInterface $statistics
     * @param VisitStatisticsInterface $visits
     * @param StatisticsRowsInterface $rows
     */
    public function __construct(
        private readonly ConsentStatisticsInterface $statistics,
        private readonly VisitStatisticsInterface $visits,
        private readonly StatisticsRowsInterface $rows
    ) {
    }

    /**
     * @inheritDoc
     */
    public function perDay(string $from, string $to, ?int $storeId): array
    {
        $counts = [];
        foreach ($this->statistics->decisionsPerDay($from, $to, $storeId) as $day => $methods) {
            foreach ($methods as $method => $decisions) {
                $counts[$day] = $this->addDecisions($counts[$day] ?? self::NONE, $method, $decisions);
            }
        }
        foreach ($this->visits->visitsPerDay($from, $to, $storeId) as $day => $kinds) {
            $counts[$day] = $this->addAsked($counts[$day] ?? self::NONE, $kinds);
        }
        ksort($counts, SORT_STRING);

        return $counts;
    }

    /**
     * @inheritDoc
     */
    public function perStore(string $from, string $to): array
    {
        $counts = [];
        foreach ($this->rows->decisionsPerStore($from, $to) as $row) {
            $counts[$row['store_id']] = $this->addDecisions(
                $counts[$row['store_id']] ?? self::NONE,
                $row['key'],
                $row['count']
            );
        }
        foreach ($this->visits->visitsPerStore($from, $to) as $storeId => $kinds) {
            $counts[$storeId] = $this->addAsked($counts[$storeId] ?? self::NONE, $kinds);
        }
        ksort($counts, SORT_NUMERIC);

        return $counts;
    }

    /**
     * @inheritDoc
     */
    public function grants(string $from, string $to, ?int $storeId): array
    {
        $grants = [];
        foreach ($this->statistics->grantsPerDay($from, $to, $storeId) as $codes) {
            foreach ($codes as $code => $decisions) {
                $grants[$code] = ($grants[$code] ?? 0) + $decisions;
            }
        }

        return $grants;
    }

    /**
     * Counts with the decisions of one method added, when the figures use the method
     *
     * @param CountsOfChoices $counts
     * @param string $method a decision method's value
     * @param int $decisions
     * @return CountsOfChoices
     */
    private function addDecisions(array $counts, string $method, int $decisions): array
    {
        $key = self::COUNTED_METHODS[$method] ?? null;
        if ($key !== null) {
            $counts[$key] += $decisions;
        }

        return $counts;
    }

    /**
     * Counts with the asked visits added
     *
     * @param CountsOfChoices $counts
     * @param array<string,int> $kinds visit kind value → visits
     * @return CountsOfChoices
     */
    private function addAsked(array $counts, array $kinds): array
    {
        $counts['asked'] += $kinds[VisitKind::Asked->value] ?? 0;

        return $counts;
    }
}
