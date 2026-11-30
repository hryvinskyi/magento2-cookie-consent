<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Hit\Fixture;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Rule as RuleResource;
use Hryvinskyi\CookieConsent\Model\ResourceModel\RuleHitLedger;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * Reads and writes the rule hit tables as they are stored, and stores the rules they count for, so a test sees what
 * a statement wrote and can seed what a reader reads
 *
 * Every write runs on the default connection, inside the test's isolating transaction.
 */
class HitTableRows
{
    /**
     * @param ResourceConnection $resource
     * @param BlockingRuleRepositoryInterface $rules
     * @param BlockingRuleFactoryInterface $ruleFactory
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly BlockingRuleRepositoryInterface $rules,
        private readonly BlockingRuleFactoryInterface $ruleFactory
    ) {
    }

    /**
     * Store a rule and answer its id
     *
     * @param RuleTarget $target
     * @param string $pattern
     * @param bool $active
     * @return int
     */
    public function storeRule(RuleTarget $target, string $pattern, bool $active = true): int
    {
        $id = $this->rules->save(
            $this->ruleFactory->create($target, $pattern, 'marketing', 'Fixture rule', $active)
        )->getId();
        if ($id === null) {
            throw new \LogicException('The rule was not stored.');
        }

        return $id;
    }

    /**
     * Make a stored rule look stored at the moment
     *
     * @param int $ruleId
     * @param int $createdAt unix seconds
     * @return void
     */
    public function storedAt(int $ruleId, int $createdAt): void
    {
        $this->connection()->update(
            $this->resource->getTableName(RuleResource::TABLE),
            ['created_at' => gmdate('Y-m-d H:i:s', $createdAt)],
            ['rule_id = ?' => $ruleId]
        );
    }

    /**
     * The hits of a rule, by day and store view
     *
     * @param int $ruleId
     * @return array<string, int> "day store" → hits
     */
    public function hits(int $ruleId): array
    {
        $rows = $this->connection()->fetchAll(
            $this->connection()->select()
                ->from($this->resource->getTableName(RuleHitLedger::HIT_TABLE))
                ->where(RuleHitLedger::RULE_ID . ' = ?', $ruleId)
                ->order([RuleHitLedger::DAY, RuleHitLedger::STORE_ID])
        );
        $hits = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $key = $this->text($row[RuleHitLedger::DAY] ?? null)
                    . ' ' . $this->text($row[RuleHitLedger::STORE_ID] ?? null);
                $hits[$key] = (int) $this->text($row[RuleHitLedger::HITS] ?? null);
            }
        }

        return $hits;
    }

    /**
     * The addresses kept for a rule, by address
     *
     * @param int $ruleId
     * @return array<string, array{paths: string, more_paths: int, sightings: int, last_seen_on: string}>
     */
    public function seen(int $ruleId): array
    {
        $rows = $this->connection()->fetchAll(
            $this->connection()->select()
                ->from($this->resource->getTableName(RuleHitLedger::SEEN_TABLE))
                ->where(RuleHitLedger::RULE_ID . ' = ?', $ruleId)
        );
        $seen = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $seen[$this->text($row[RuleHitLedger::ADDRESS] ?? null)] = [
                    'paths' => $this->text($row[RuleHitLedger::PATHS] ?? null),
                    'more_paths' => (int) $this->text($row[RuleHitLedger::MORE_PATHS] ?? null),
                    'sightings' => (int) $this->text($row[RuleHitLedger::SIGHTINGS] ?? null),
                    'last_seen_on' => $this->text($row[RuleHitLedger::LAST_SEEN_ON] ?? null),
                ];
            }
        }

        return $seen;
    }

    /**
     * The first hit reports of a day and store view; null without a row
     *
     * @param string $day
     * @param int $storeId
     * @return int|null
     */
    public function reports(string $day, int $storeId): ?int
    {
        $value = $this->connection()->fetchOne(
            $this->connection()->select()
                ->from($this->resource->getTableName(RuleHitLedger::REPORT_TABLE), [RuleHitLedger::REPORTS])
                ->where(RuleHitLedger::DAY . ' = ?', $day)
                ->where(RuleHitLedger::STORE_ID . ' = ?', $storeId)
        );

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * Store a held-back address of a rule as it is kept
     *
     * @param int $ruleId
     * @param string $address
     * @param string $lastSeenOn
     * @param int $sightings
     * @return void
     */
    public function insertSeen(int $ruleId, string $address, string $lastSeenOn, int $sightings = 1): void
    {
        $this->connection()->insert($this->resource->getTableName(RuleHitLedger::SEEN_TABLE), [
            RuleHitLedger::RULE_ID => $ruleId,
            RuleHitLedger::ADDRESS_HASH => hash('sha256', $address, true),
            RuleHitLedger::ADDRESS => $address,
            RuleHitLedger::PATHS => '/',
            RuleHitLedger::MORE_PATHS => 0,
            RuleHitLedger::SIGHTINGS => $sightings,
            RuleHitLedger::LAST_SEEN_ON => $lastSeenOn,
        ]);
    }

    /**
     * The default connection
     *
     * @return AdapterInterface
     */
    public function connection(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * @param mixed $value
     * @return string
     */
    private function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
