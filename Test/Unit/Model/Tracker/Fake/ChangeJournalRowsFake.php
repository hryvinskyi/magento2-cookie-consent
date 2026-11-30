<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Model\Tracker\ChangeJournalRowsInterface;

/**
 * The change journal as a list in memory; each appended row is stamped with the clock the test sets
 */
class ChangeJournalRowsFake implements ChangeJournalRowsInterface
{
    /**
     * @var list<array{tracker_id: int|null, storage_kind: string, pattern: string, change: string,
     *     changed_at: int, revision: int}>
     */
    public array $rows = [];

    /**
     * @var list<int>
     */
    public array $reads = [];

    /**
     * @var int
     */
    public int $now = 1_700_000_000;

    public function append(
        ?int $trackerId,
        StorageKind $kind,
        string $pattern,
        TrackerChangeKind $change,
        int $revision
    ): void {
        $this->rows[] = [
            'tracker_id' => $trackerId,
            'storage_kind' => $kind->value,
            'pattern' => $pattern,
            'change' => $change->value,
            'changed_at' => $this->now++,
            'revision' => $revision,
        ];
    }

    public function madeUnder(int $revision): array
    {
        $this->reads[] = $revision;
        $rows = [];
        foreach ($this->rows as $row) {
            if ($row['revision'] === $revision) {
                unset($row['revision']);
                $rows[] = $row;
            }
        }

        return $rows;
    }

    public function pruneBefore(int $revision): int
    {
        $before = count($this->rows);
        $this->rows = array_values(array_filter(
            $this->rows,
            static fn (array $row): bool => $row['revision'] >= $revision
        ));

        return $before - count($this->rows);
    }
}
