<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake;

use Hryvinskyi\CookieConsent\Model\Record\RecordChainRowsInterface;
use Hryvinskyi\CookieConsent\Model\Record\RecordRowsInterface;

/**
 * The record rows in memory by record id, recording every read, every lock, every delete batch and the transaction
 *
 * A row added gets the next record id, so the order rows are added in is the order the server recorded them.
 *
 * @phpstan-import-type RecordRow from RecordRowsInterface
 */
class RecordChainRowsFake implements RecordChainRowsInterface
{
    public const HASH = 'a3f1c2d4e5b6978812ab34cd56ef7890a1b2c3d4e5f60718293a4b5c6d7e8f90';
    public const DECIDED_AT = 1794528000;

    /**
     * @var array<int, RecordRow>
     */
    public array $rows = [];

    /**
     * @var int how many reads asked for a lock
     */
    public int $locks = 0;

    /**
     * @var int how many reads were made without one
     */
    public int $plainReads = 0;

    /**
     * @var list<list<int>> the record ids of each delete statement
     */
    public array $deleteBatches = [];

    /**
     * @var list<string> `open`, `commit` and `rollback`, in the order asked
     */
    public array $transaction = [];

    /**
     * Store a valid row under the next record id
     *
     * @param string $consentId
     * @param string|null $replacesId
     * @param int $isTest
     * @return int the record id
     */
    public function add(string $consentId, ?string $replacesId = null, int $isTest = 0): int
    {
        $recordId = $this->rows === [] ? 1 : max(array_keys($this->rows)) + 1;
        $this->rows[$recordId] = [
            'consent_id' => $consentId,
            'replaces_id' => $replacesId,
            'store_id' => 1,
            'policy_hash' => self::HASH,
            'revision' => 1,
            'method' => 'accept_all',
            'granted_codes' => 'necessary-statistics',
            'decided_at' => self::DECIDED_AT,
            'recorded_at' => self::DECIDED_AT + $recordId,
            'ip' => null,
            'user_agent' => '',
            'is_test' => $isTest === 1 ? 1 : 0,
            'source' => 'banner',
            'page' => '/women.html',
        ];

        return $recordId;
    }

    /**
     * The consent ids stored, by record id
     *
     * @return array<int, string>
     */
    public function consentIds(): array
    {
        return array_map(static fn (array $row): string => $row['consent_id'], $this->rows);
    }

    public function link(string $consentId, bool $lock = false): ?array
    {
        $this->count($lock);
        foreach ($this->rows as $recordId => $row) {
            if ($row['consent_id'] === $consentId) {
                return ['record_id' => $recordId, 'consent_id' => $consentId, 'replaces_id' => $row['replaces_id']];
            }
        }

        return null;
    }

    public function claimant(string $consentId, bool $lock = false): ?array
    {
        $this->count($lock);
        ksort($this->rows);
        foreach ($this->rows as $recordId => $row) {
            if ($row['replaces_id'] === $consentId) {
                return ['record_id' => $recordId, 'consent_id' => $row['consent_id'], 'replaces_id' => $consentId];
            }
        }

        return null;
    }

    public function rowsByIds(array $recordIds): array
    {
        $this->count(false);

        return array_intersect_key($this->rows, array_flip($recordIds));
    }

    public function deleteIds(array $recordIds): int
    {
        $this->deleteBatches[] = $recordIds;
        $deleted = 0;
        foreach ($recordIds as $recordId) {
            if (isset($this->rows[$recordId])) {
                unset($this->rows[$recordId]);
                ++$deleted;
            }
        }

        return $deleted;
    }

    public function openTransaction(): void
    {
        $this->transaction[] = 'open';
    }

    public function commitTransaction(): void
    {
        $this->transaction[] = 'commit';
    }

    public function rollBackTransaction(): void
    {
        $this->transaction[] = 'rollback';
    }

    private function count(bool $lock): void
    {
        if ($lock) {
            ++$this->locks;
        } else {
            ++$this->plainReads;
        }
    }
}
