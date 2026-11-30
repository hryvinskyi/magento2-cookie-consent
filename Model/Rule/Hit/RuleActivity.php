<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\SeenAddressInterface;
use Hryvinskyi\CookieConsent\Api\RuleActivityInterface;

/**
 * Reads the activity of every stored rule in one query per counter table, besides the rules themselves
 *
 * The hits and the reports are each read once for the period and the stale window together, the held-back addresses
 * once for the period; the visits only when they are the basis, and the hosts that set names without consent only
 * when a rule is stale. A rule nothing was reported for has no hits, a share of 0 and no address.
 *
 * @phpstan-import-type SeenRow from HitRowsInterface
 */
class RuleActivity implements RuleActivityInterface
{
    private const NO_HITS = ['period' => 0, 'stale' => 0];

    /**
     * @param HitPeriods $periods
     * @param HitRowsInterface $rows
     * @param BlockingRuleRepositoryInterface $rules
     * @param StaleRule $staleRule
     * @param ReplacementHost $replacements
     * @param RuleActivityFactoryInterface $activities
     * @param SeenAddressFactoryInterface $addresses
     */
    public function __construct(
        private readonly HitPeriods $periods,
        private readonly HitRowsInterface $rows,
        private readonly BlockingRuleRepositoryInterface $rules,
        private readonly StaleRule $staleRule,
        private readonly ReplacementHost $replacements,
        private readonly RuleActivityFactoryInterface $activities,
        private readonly SeenAddressFactoryInterface $addresses
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forRules(int $days = 7): array
    {
        if ($days < 1 || $days > self::MAX_DAYS) {
            throw new \InvalidArgumentException('The rule hits are read over 1 to ' . self::MAX_DAYS . ' days.');
        }
        $period = $this->periods->lastDays($days);
        $reports = $this->rows->reports($period['from'], $period['staleFrom']);
        $whole = $this->periods->whole($period, $reports['period']);
        $hits = $this->rows->hits($period['from'], $period['staleFrom']);
        $seen = $this->rows->seen($period['from']);

        $candidates = null;
        $activities = [];
        foreach ($this->rules->getList() as $rule) {
            $ruleId = $rule->getId();
            if ($ruleId === null) {
                continue;
            }
            $ruleHits = $hits[$ruleId] ?? self::NO_HITS;
            $stale = $this->staleRule->isStale(
                $rule->isActive(),
                $rule->getCreatedAt(),
                $period['now'],
                $ruleHits['stale'],
                $reports['stale']
            );
            $replacement = null;
            if ($stale) {
                $candidates ??= $this->replacements->candidates();
                $replacement = $this->replacements->among($rule->getTarget(), $rule->getPatterns(), $candidates);
            }
            $activities[$ruleId] = $this->activities->create(
                $ruleId,
                $ruleHits['period'],
                $this->periods->share($ruleHits['period'], $whole['whole']),
                $whole['basis'],
                $this->recent($seen[$ruleId] ?? []),
                $stale,
                $replacement
            );
        }
        ksort($activities);

        return $activities;
    }

    /**
     * The held-back addresses of a rule, as the contract reads them
     *
     * @param list<SeenRow> $rows
     * @return list<SeenAddressInterface>
     */
    private function recent(array $rows): array
    {
        $recent = [];
        foreach (array_slice($rows, 0, SeenAddressInterface::MAX_ADDRESSES) as $row) {
            $recent[] = $this->addresses->create(
                $row['address'],
                array_slice($row['paths'], 0, SeenAddressInterface::MAX_PATHS),
                $row['more_paths'],
                $row['sightings'],
                $row['last_seen_on']
            );
        }

        return $recent;
    }
}
