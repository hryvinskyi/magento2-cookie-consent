<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake;

use Hryvinskyi\CookieConsent\Model\Check\CheckRunRowsInterface;

/**
 * Rows in memory; a transaction that throws puts every row back as it was
 */
class CheckRunRowsFake implements CheckRunRowsInterface
{
    /** @var array<int, array<string, int|string|null>> */
    public array $rows = [];

    /** @var list<bool> each read: whether it was locked */
    public array $locks = [];

    public function insert(array $row): int
    {
        $id = count($this->rows) + 1;
        $this->rows[$id] = ['run_id' => $id, ...$row];

        return $id;
    }

    public function write(int $runId, array $row): void
    {
        $this->rows[$runId] = ['run_id' => $runId, ...$row];
    }

    public function byId(int $runId, bool $lock): ?array
    {
        $this->locks[] = $lock;

        return isset($this->rows[$runId]) ? $this->typed($this->rows[$runId]) : null;
    }

    public function byTokenHash(string $tokenHash, bool $lock): ?array
    {
        foreach ($this->rows as $id => $row) {
            if ($row['token_hash'] === $tokenHash) {
                return $this->byId($id, $lock);
            }
        }

        return null;
    }

    public function stopRunning(int $storeId, int $now): void
    {
        foreach ($this->rows as $id => $row) {
            if ($row['store_id'] === $storeId && $row['status'] === 'running') {
                $this->rows[$id]['status'] = 'stopped';
                $this->rows[$id]['finished_at'] = $now;
            }
        }
    }

    public function latestFinished(int $storeId): ?array
    {
        return null;
    }

    public function prune(int $before): int
    {
        return 0;
    }

    public function transactional(callable $work): mixed
    {
        $rows = $this->rows;
        try {
            return $work();
        } catch (\Throwable $e) {
            $this->rows = $rows;
            throw $e;
        }
    }

    /**
     * @param array<string,int|string|null> $row
     * @return array{run_id: int, store_id: int, admin_user_id: int, token_hash: string, status: string,
     *     stage: string, fingerprint: string, observations: string, results: string, created_at: int,
     *     reported_at: int|null, finished_at: int|null}
     */
    private function typed(array $row): array
    {
        return [
            'run_id' => (int) $row['run_id'],
            'store_id' => (int) $row['store_id'],
            'admin_user_id' => (int) $row['admin_user_id'],
            'token_hash' => (string) $row['token_hash'],
            'status' => (string) $row['status'],
            'stage' => (string) $row['stage'],
            'fingerprint' => (string) $row['fingerprint'],
            'observations' => (string) $row['observations'],
            'results' => (string) $row['results'],
            'created_at' => (int) $row['created_at'],
            'reported_at' => $row['reported_at'] === null ? null : (int) $row['reported_at'],
            'finished_at' => $row['finished_at'] === null ? null : (int) $row['finished_at'],
        ];
    }
}
