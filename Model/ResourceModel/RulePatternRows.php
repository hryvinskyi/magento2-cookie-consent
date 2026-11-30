<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Model\Rule\RulePatternRowsInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Adapter\DuplicateException;
use Magento\Framework\Exception\AlreadyExistsException;

/**
 * The pattern table of the blocking rules
 *
 * The unique key on target and pattern compares as the table's collation does, without regard to letter case, so a
 * taken pattern is looked up by that comparison and matched back to the given one in lower case. A rule's rows go
 * when the rule goes: the rule id is a foreign key with cascade. Replacing a rule's patterns runs on the caller's
 * transaction, if it has one.
 */
class RulePatternRows implements RulePatternRowsInterface
{
    public const TABLE = 'hryvinskyi_cookie_consent_rule_pattern';
    public const PATTERN_ID = 'pattern_id';
    public const RULE_ID = 'rule_id';
    public const TARGET = 'target';
    public const PATTERN = 'pattern';

    /**
     * @param ResourceConnection $resources
     */
    public function __construct(private readonly ResourceConnection $resources)
    {
    }

    /**
     * @inheritDoc
     */
    public function forRules(array $ruleIds): array
    {
        if ($ruleIds === []) {
            return [];
        }
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->table(), [self::RULE_ID, self::PATTERN])
            ->where(self::RULE_ID . ' IN (?)', $ruleIds)
            ->order(self::PATTERN_ID . ' ASC');

        $patterns = [];
        foreach ($this->rows($connection->fetchAll($select)) as [$ruleId, $pattern]) {
            $patterns[$ruleId][] = $pattern;
        }

        return $patterns;
    }

    /**
     * @inheritDoc
     */
    public function takenBy(RuleTarget $target, array $patterns, ?int $exceptRuleId): array
    {
        if ($patterns === []) {
            return [];
        }
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->table(), [self::RULE_ID, self::PATTERN])
            ->where(self::TARGET . ' = ?', $target->value)
            ->where(self::PATTERN . ' IN (?)', $patterns);
        if ($exceptRuleId !== null) {
            $select->where(self::RULE_ID . ' <> ?', $exceptRuleId);
        }

        $holders = [];
        foreach ($this->rows($connection->fetchAll($select)) as [$ruleId, $pattern]) {
            $holders[mb_strtolower($pattern, 'UTF-8')] = $ruleId;
        }

        $taken = [];
        foreach ($patterns as $pattern) {
            $holder = $holders[mb_strtolower($pattern, 'UTF-8')] ?? null;
            if ($holder !== null) {
                $taken[$pattern] = $holder;
            }
        }

        return $taken;
    }

    /**
     * @inheritDoc
     */
    public function replace(int $ruleId, RuleTarget $target, array $patterns): void
    {
        $connection = $this->connection();
        $connection->delete($this->table(), [self::RULE_ID . ' = ?' => $ruleId]);
        if ($patterns === []) {
            return;
        }

        $rows = [];
        foreach ($patterns as $pattern) {
            $rows[] = [self::RULE_ID => $ruleId, self::TARGET => $target->value, self::PATTERN => $pattern];
        }
        try {
            $connection->insertMultiple($this->table(), $rows);
        } catch (DuplicateException $e) {
            throw new AlreadyExistsException(__('Another blocking rule already has this address.'), $e);
        }
    }

    /**
     * The rule id and the pattern of each fetched row; a row without both is skipped
     *
     * @param array<mixed> $fetched
     * @return list<array{0: int, 1: string}>
     */
    private function rows(array $fetched): array
    {
        $rows = [];
        foreach ($fetched as $row) {
            if (!is_array($row)) {
                continue;
            }
            $ruleId = $row[self::RULE_ID] ?? null;
            $pattern = $row[self::PATTERN] ?? null;
            if (is_numeric($ruleId) && is_string($pattern)) {
                $rows[] = [(int) $ruleId, $pattern];
            }
        }

        return $rows;
    }

    /**
     * The pattern table's name, with the installation's prefix
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resources->getTableName(self::TABLE);
    }

    /**
     * The connection the pattern table lives on
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->resources->getConnection();
    }
}
