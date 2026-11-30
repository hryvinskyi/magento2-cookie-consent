<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RecordExportStatus;
use Hryvinskyi\CookieConsent\Model\Export\ExportJobRowsInterface;

/**
 * The export rows in memory, with every guarded write refused exactly as the table's guarded update refuses it
 *
 * @phpstan-import-type ExportRow from ExportJobRowsInterface
 */
class ExportJobRowsFake implements ExportJobRowsInterface
{
    /**
     * @var array<int, ExportRow>
     */
    public array $rows = [];

    /**
     * @var list<string> `open`, `commit` and `rollback`, in the order asked
     */
    public array $transaction = [];

    /**
     * @var int how many reads of the active export asked for a lock
     */
    public int $locks = 0;

    /**
     * @var (callable(int): void)|null called with the export's id after each progress write
     */
    public $afterProgress = null;

    /**
     * Store a row as given, the rest of it defaulted
     *
     * @param array<string, int|string|bool|null> $row
     * @return int
     */
    public function seed(array $row): int
    {
        $id = $this->rows === [] ? 1 : max(array_keys($this->rows)) + 1;
        $full = $row + [
            'export_id' => $id,
            'admin_user_id' => 7,
            'status' => RecordExportStatus::Queued->value,
            'filters' => '{"from":null,"to":null,"store":null,"method":null,"test":false}',
            'total' => 0,
            'total_capped' => false,
            'done' => 0,
            'cursor_id' => null,
            'file' => null,
            'created_at' => 1794657600,
            'updated_at' => 1794657600,
            'ready_at' => null,
            'expires_at' => null,
        ];
        /** @var ExportRow $full */
        $this->rows[$id] = $full;

        return $id;
    }

    /**
     * Let another run take a running export over: its heartbeat and its file
     *
     * @param int $exportId
     * @param int $updatedAt
     * @param string $file
     * @return void
     */
    public function takeOver(int $exportId, int $updatedAt, string $file): void
    {
        $row = $this->rows[$exportId] ?? throw new \LogicException('No such export to take over.');
        $row['updated_at'] = $updatedAt;
        $row['file'] = $file;
        $this->rows[$exportId] = $row;
    }

    public function insert(int $adminUserId, string $filters, int $total, bool $totalCapped, int $now): int
    {
        return $this->seed([
            'admin_user_id' => $adminUserId,
            'filters' => $filters,
            'total' => $total,
            'total_capped' => $totalCapped,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function byId(int $exportId): ?array
    {
        return $this->rows[$exportId] ?? null;
    }

    public function active(int $adminUserId, bool $lock = false): ?array
    {
        if ($lock) {
            ++$this->locks;
        }
        foreach (array_reverse($this->rows, true) as $row) {
            if ($row['admin_user_id'] === $adminUserId
                && in_array($row['status'], ['queued', 'running'], true)
            ) {
                return $row;
            }
        }

        return null;
    }

    public function latest(int $adminUserId): ?array
    {
        foreach (array_reverse($this->rows, true) as $row) {
            if ($row['admin_user_id'] === $adminUserId) {
                return $row;
            }
        }

        return null;
    }

    public function claimable(int $staleBefore): ?array
    {
        foreach ($this->rows as $row) {
            if ($row['status'] === 'queued' || ($row['status'] === 'running' && $row['updated_at'] < $staleBefore)) {
                return $row;
            }
        }

        return null;
    }

    public function claim(int $exportId, RecordExportStatus $seenStatus, int $seenUpdatedAt, int $now): bool
    {
        $row = $this->rows[$exportId] ?? null;
        if ($row === null || $row['status'] !== $seenStatus->value || $row['updated_at'] !== $seenUpdatedAt) {
            return false;
        }
        $this->rows[$exportId]['status'] = 'running';
        $this->rows[$exportId]['updated_at'] = $now;

        return true;
    }

    public function startFile(int $exportId, int $heldAt, string $file, int $now): bool
    {
        return $this->held(
            $exportId,
            $heldAt,
            ['file' => $file, 'cursor_id' => null, 'done' => 0, 'updated_at' => $now]
        );
    }

    public function progress(int $exportId, int $heldAt, int $done, int $cursor, int $now): bool
    {
        $held = $this->held($exportId, $heldAt, ['done' => $done, 'cursor_id' => $cursor, 'updated_at' => $now]);
        if ($held && $this->afterProgress !== null) {
            ($this->afterProgress)($exportId);
        }

        return $held;
    }

    public function release(int $exportId, int $heldAt, int $now): bool
    {
        return $this->held($exportId, $heldAt, ['status' => 'queued', 'updated_at' => $now]);
    }

    public function finish(int $exportId, int $heldAt, int $now, int $expiresAt): bool
    {
        return $this->held(
            $exportId,
            $heldAt,
            ['status' => 'ready', 'updated_at' => $now, 'ready_at' => $now, 'expires_at' => $expiresAt]
        );
    }

    public function fail(int $exportId, int $heldAt, int $now): bool
    {
        return $this->held($exportId, $heldAt, ['status' => 'failed', 'updated_at' => $now]);
    }

    public function cancel(int $exportId, int $adminUserId, int $now): bool
    {
        $row = $this->rows[$exportId] ?? null;
        if ($row === null
            || $row['admin_user_id'] !== $adminUserId
            || !in_array($row['status'], ['queued', 'running'], true)
        ) {
            return false;
        }
        $this->rows[$exportId]['status'] = 'cancelled';
        $this->rows[$exportId]['updated_at'] = $now;

        return true;
    }

    public function expired(int $now): array
    {
        return array_values(array_filter(
            $this->rows,
            static fn (array $row): bool => $row['status'] === 'ready'
                && $row['expires_at'] !== null
                && $row['expires_at'] <= $now
        ));
    }

    public function finishedBefore(int $before): array
    {
        return array_values(array_filter(
            $this->rows,
            static fn (array $row): bool => in_array($row['status'], ['ready', 'cancelled', 'failed'], true)
                && $row['updated_at'] < $before
        ));
    }

    public function files(): array
    {
        $files = [];
        foreach ($this->rows as $row) {
            if ($row['file'] !== null) {
                $files[] = $row['file'];
            }
        }

        return $files;
    }

    public function deleteIds(array $exportIds): int
    {
        $deleted = 0;
        foreach ($exportIds as $id) {
            if (isset($this->rows[$id])) {
                unset($this->rows[$id]);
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

    /**
     * Write a running export's columns if it still runs under the heartbeat given
     *
     * @param int $exportId
     * @param int $heldAt
     * @param array<string, int|string|null> $columns
     * @return bool
     */
    private function held(int $exportId, int $heldAt, array $columns): bool
    {
        $row = $this->rows[$exportId] ?? null;
        if ($row === null || $row['status'] !== 'running' || $row['updated_at'] !== $heldAt) {
            return false;
        }
        /** @var ExportRow $changed */
        $changed = $columns + $row;
        $this->rows[$exportId] = $changed;

        return true;
    }
}
