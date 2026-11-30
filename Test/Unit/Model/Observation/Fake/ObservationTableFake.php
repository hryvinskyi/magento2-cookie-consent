<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamp;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationRowsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\PruneRowsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\ReportRowsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\StatusRowsInterface;

/**
 * The observation table held in memory, applying every write's condition as the SQL does
 *
 * Counts every call that would reach the database, and every one of them that writes. A transaction is a copy of
 * the rows and their decision stamps taken when it opens and put back when it rolls back. Told to fail, every call
 * throws.
 *
 * @phpstan-import-type ObservationRow from ObservationRowsInterface
 */
class ObservationTableFake implements
    ObservationRowsInterface,
    ReportRowsInterface,
    StatusRowsInterface,
    PruneRowsInterface
{
    /**
     * @var array<int, ObservationRow>
     */
    public array $rows = [];

    /**
     * @var int
     */
    public int $queries = 0;

    /**
     * @var int
     */
    public int $writes = 0;

    /**
     * @var bool
     */
    public bool $failing = false;

    /**
     * Whether a transaction someone else opened is open
     *
     * @var bool
     */
    public bool $callerTransaction = false;

    /**
     * Tracker id → whether a person reviewed it; a tracker missing here is gone
     *
     * @var array<int, bool>
     */
    public array $trackers = [];

    /**
     * @var list<string>
     */
    public array $transactions = [];

    /**
     * Row id → the stamp its last decision wrote; absent when the row holds none
     *
     * @var array<int, DecisionStamp>
     */
    public array $stamps = [];

    /**
     * @var list<array<int, ObservationRow>>
     */
    private array $savepoints = [];

    /**
     * @var list<array<int, DecisionStamp>>
     */
    private array $stampSavepoints = [];

    /**
     * @var int
     */
    private int $nextId = 1;

    /**
     * Put a row in the table directly, as an earlier request would have stored it
     *
     * @param StorageKind $kind
     * @param string $name
     * @param array<string, mixed> $columns any column of the row to set
     * @return int the row's id
     */
    public function seed(StorageKind $kind, string $name, array $columns = []): int
    {
        $id = $this->nextId++;
        $row = [
            'observation_id' => $id,
            'storage_kind' => $kind->value,
            'name' => $name,
            'status' => ObservationStatus::Waiting->value,
            'evidence' => Evidence::Browser->value,
            'days_seen' => 1,
            'first_seen_on' => '2026-11-01',
            'last_seen_on' => '2026-11-01',
            'path' => '',
            'initiator' => '',
            'tracker_id' => null,
            'is_auto_barred' => false,
        ];
        foreach ($columns as $column => $value) {
            $row[$column] = $value;
        }
        /** @var ObservationRow $row */
        $this->rows[$id] = $row;

        return $id;
    }

    /**
     * The row of the kind and name, as stored
     *
     * @param StorageKind $kind
     * @param string $name
     * @return ObservationRow|null
     */
    public function row(StorageKind $kind, string $name): ?array
    {
        foreach ($this->rows as $row) {
            if ($row['storage_kind'] === $kind->value && $row['name'] === $name) {
                return $row;
            }
        }

        return null;
    }

    public function byId(int $id): ?array
    {
        $this->query();

        return $this->rows[$id] ?? null;
    }

    public function byName(StorageKind $kind, string $name): ?array
    {
        $this->query();

        return $this->row($kind, $name);
    }

    public function known(StorageKind $kind): array
    {
        $this->query();
        $known = [];
        foreach ($this->rows as $row) {
            if ($row['storage_kind'] === $kind->value) {
                $known[] = [
                    'name' => $row['name'],
                    'last_seen_on' => $row['last_seen_on'],
                    'evidence' => $row['evidence'],
                    'status' => $row['status'],
                ];
            }
        }

        return $known;
    }

    public function inTransaction(): bool
    {
        return $this->callerTransaction;
    }

    public function touch(StorageKind $kind, string $name, Evidence $evidence, string $day): bool
    {
        $this->write();
        $row = $this->row($kind, $name);
        if ($row === null) {
            return false;
        }
        $rises = $row['evidence'] === Evidence::Browser->value && $evidence === Evidence::Server;
        if (!($row['last_seen_on'] < $day) && !$rises) {
            return false;
        }

        $updated = $row;
        $updated['days_seen'] = $row['days_seen'] + ($row['last_seen_on'] < $day ? 1 : 0);
        $updated['last_seen_on'] = max($row['last_seen_on'], $day);
        $updated['evidence'] = $evidence === Evidence::Server ? Evidence::Server->value : $row['evidence'];
        $this->rows[$row['observation_id']] = $updated;

        return true;
    }

    public function insert(
        StorageKind $kind,
        string $name,
        Evidence $evidence,
        string $day,
        string $path,
        string $initiator
    ): bool {
        $this->write();
        if ($this->row($kind, $name) !== null) {
            return false;
        }
        $this->seed($kind, $name, [
            'evidence' => $evidence->value,
            'first_seen_on' => $day,
            'last_seen_on' => $day,
            'path' => $path,
            'initiator' => $initiator,
        ]);

        return true;
    }

    public function removeWaiting(StorageKind $kind, string $name): bool
    {
        $this->write();
        $row = $this->row($kind, $name);
        if ($row === null || $row['status'] !== ObservationStatus::Waiting->value) {
            return false;
        }
        unset($this->rows[$row['observation_id']]);

        return true;
    }

    public function countWaiting(): int
    {
        $this->query();

        return count(array_filter(
            $this->rows,
            static fn (array $row): bool => $row['status'] === ObservationStatus::Waiting->value
        ));
    }

    public function evictable(Evidence $evidence, ?int $maxDays): ?array
    {
        $this->query();
        $candidates = array_values(array_filter(
            $this->rows,
            static fn (array $row): bool => $row['status'] === ObservationStatus::Waiting->value
                && $row['evidence'] === $evidence->value
                && ($maxDays === null || $row['days_seen'] <= $maxDays)
        ));
        usort(
            $candidates,
            static fn (array $a, array $b): int => ($maxDays === null ? $a['days_seen'] <=> $b['days_seen'] : 0)
                ?: strcmp($a['last_seen_on'], $b['last_seen_on'])
                ?: $a['observation_id'] <=> $b['observation_id']
        );
        $row = $candidates[0] ?? null;

        return $row === null ? null : [
            'observation_id' => $row['observation_id'],
            'storage_kind' => $row['storage_kind'],
            'name' => $row['name'],
            'days_seen' => $row['days_seen'],
        ];
    }

    public function evict(int $id): bool
    {
        return $this->deleteWaiting($id);
    }

    public function openTransaction(): void
    {
        $this->guard();
        $this->transactions[] = 'open';
        $this->savepoints[] = $this->rows;
        $this->stampSavepoints[] = $this->stamps;
    }

    public function commitTransaction(): void
    {
        $this->transactions[] = 'commit';
        array_pop($this->savepoints);
        array_pop($this->stampSavepoints);
    }

    public function rollBackTransaction(): void
    {
        $this->transactions[] = 'rollback';
        $this->rows = array_pop($this->savepoints) ?? $this->rows;
        $this->stamps = array_pop($this->stampSavepoints) ?? $this->stamps;
    }

    public function markDeclared(int $id, int $trackerId, DecisionStamp $stamp): bool
    {
        return $this->stamped($id, $stamp, $this->change(
            $id,
            ObservationStatus::Waiting,
            static function (array $row) use ($trackerId): array {
                $row['status'] = ObservationStatus::Declared->value;
                $row['tracker_id'] = $trackerId;

                return $row;
            }
        ));
    }

    public function markIgnored(int $id, DecisionStamp $stamp): bool
    {
        $changed = $this->change($id, ObservationStatus::Waiting, static function (array $row): array {
            $row['status'] = ObservationStatus::Ignored->value;
            $row['is_auto_barred'] = true;

            return $row;
        });

        return $this->stamped($id, $stamp, $changed);
    }

    public function markRestored(int $id): bool
    {
        $changed = $this->change($id, ObservationStatus::Ignored, static function (array $row): array {
            $row['status'] = ObservationStatus::Waiting->value;

            return $row;
        });

        return $this->stamped($id, null, $changed);
    }

    public function stampDeclaredAs(int $trackerId, DecisionStamp $stamp): void
    {
        $this->write();
        foreach ($this->rows as $id => $row) {
            if ($row['status'] === ObservationStatus::Declared->value && $row['tracker_id'] === $trackerId) {
                $this->stamps[$id] = $stamp;
            }
        }
    }

    public function lockDeclaredAs(int $trackerId): ?int
    {
        $this->query();
        if (($this->trackers[$trackerId] ?? true) === true) {
            return null;
        }
        foreach ($this->rows as $id => $row) {
            if ($row['status'] === ObservationStatus::Declared->value && $row['tracker_id'] === $trackerId) {
                return $id;
            }
        }

        return null;
    }

    public function markReopened(int $id, int $trackerId): bool
    {
        if (($this->rows[$id]['tracker_id'] ?? null) !== $trackerId) {
            $this->write();

            return false;
        }

        $changed = $this->change($id, ObservationStatus::Declared, static function (array $row): array {
            $row['status'] = ObservationStatus::Waiting->value;
            $row['tracker_id'] = null;
            $row['is_auto_barred'] = true;

            return $row;
        });

        return $this->stamped($id, null, $changed);
    }

    public function deleteWaiting(int $id): bool
    {
        $this->write();
        if (($this->rows[$id]['status'] ?? null) !== ObservationStatus::Waiting->value) {
            return false;
        }
        unset($this->rows[$id]);

        return true;
    }

    public function deleteWaitingSeenBefore(string $day, int $limit): int
    {
        return $this->deleteWhere(
            static fn (array $row): bool => $row['status'] === ObservationStatus::Waiting->value
                && $row['last_seen_on'] < $day,
            $limit
        );
    }

    public function deleteServedDeclared(string $decidedBefore, int $limit): int
    {
        return $this->deleteWhere(
            fn (array $row): bool => $row['status'] === ObservationStatus::Declared->value
                && ($row['tracker_id'] === null || ($this->trackers[$row['tracker_id']] ?? true))
                && (!isset($this->stamps[$row['observation_id']])
                    || gmdate('Y-m-d H:i:s', $this->stamps[$row['observation_id']]->getDecidedAt()) < $decidedBefore),
            $limit
        );
    }

    /**
     * @param callable(ObservationRow): bool $matches
     * @param int $limit
     * @return int
     */
    private function deleteWhere(callable $matches, int $limit): int
    {
        $this->write();
        $deleted = 0;
        foreach ($this->rows as $id => $row) {
            if ($deleted < $limit && $matches($row)) {
                unset($this->rows[$id]);
                ++$deleted;
            }
        }

        return $deleted;
    }

    /**
     * Write the stamp of a change that applied, or clear it for null
     */
    private function stamped(int $id, ?DecisionStamp $stamp, bool $changed): bool
    {
        if ($changed && $stamp !== null) {
            $this->stamps[$id] = $stamp;
        }
        if ($changed && $stamp === null) {
            unset($this->stamps[$id]);
        }

        return $changed;
    }

    /**
     * @param int $id
     * @param ObservationStatus $from
     * @param callable(ObservationRow): ObservationRow $change
     * @return bool
     */
    private function change(int $id, ObservationStatus $from, callable $change): bool
    {
        $this->write();
        $row = $this->rows[$id] ?? null;
        if ($row === null || $row['status'] !== $from->value) {
            return false;
        }
        $this->rows[$id] = $change($row);

        return true;
    }

    private function query(): void
    {
        $this->guard();
        ++$this->queries;
    }

    private function write(): void
    {
        $this->query();
        ++$this->writes;
    }

    private function guard(): void
    {
        if ($this->failing) {
            throw new \RuntimeException('The table fails for the name _secret_name.');
        }
    }
}
