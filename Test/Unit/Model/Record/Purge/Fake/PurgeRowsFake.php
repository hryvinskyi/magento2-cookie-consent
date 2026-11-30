<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Purge\Fake;

use Hryvinskyi\CookieConsent\Model\Record\Purge\PurgeRowsInterface;

/**
 * Records and orphan snapshots as lists of the times they were stored; a delete takes the oldest ones first
 */
class PurgeRowsFake implements PurgeRowsInterface
{
    /**
     * @var list<int> recorded_at of each record
     */
    public array $records = [];

    /**
     * @var list<int> created_at of each snapshot no record names
     */
    public array $orphanSnapshots = [];

    /**
     * @var list<array{string, int, int}> what was asked: kind, before, limit
     */
    public array $calls = [];

    public function deleteRecordsBefore(int $before, int $limit): int
    {
        $this->calls[] = ['records', $before, $limit];

        return $this->deleteFrom($this->records, $before, $limit);
    }

    public function deleteOrphanSnapshotsBefore(int $before, int $limit): int
    {
        $this->calls[] = ['snapshots', $before, $limit];

        return $this->deleteFrom($this->orphanSnapshots, $before, $limit);
    }

    /**
     * @param list<int> $rows
     * @param int $before
     * @param int $limit
     * @return int
     */
    private function deleteFrom(array &$rows, int $before, int $limit): int
    {
        sort($rows);
        $deleted = 0;
        $kept = [];
        foreach ($rows as $storedAt) {
            if ($storedAt < $before && $deleted < $limit) {
                $deleted++;
                continue;
            }
            $kept[] = $storedAt;
        }
        $rows = $kept;

        return $deleted;
    }
}
