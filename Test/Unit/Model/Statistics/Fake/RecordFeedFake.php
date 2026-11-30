<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake;

use Hryvinskyi\CookieConsent\Model\Statistics\RecordFeedInterface;

/**
 * Records in id order: those the test adds, then any number of generated ones above them
 *
 * @phpstan-import-type FeedRow from RecordFeedInterface
 */
class RecordFeedFake implements RecordFeedInterface
{
    /**
     * @var list<FeedRow>
     */
    public array $records = [];

    /**
     * @var list<array{int, int}> each call's id and limit
     */
    public array $calls = [];

    /**
     * Generated records with ids from 1 to this number, recorded at $generatedAt, when no record was added
     *
     * @var int
     */
    public int $generated = 0;

    /**
     * @var int
     */
    public int $generatedAt = 0;

    /**
     * Where each read is noted, when the test follows the steps
     *
     * @var StepLog|null
     */
    public ?StepLog $log = null;

    /**
     * Add a record
     *
     * @param int $recordId
     * @param int $recordedAt
     * @param string $method
     * @param string $codes
     * @param int $storeId
     * @param bool $test whether the record is a test record
     * @return void
     */
    public function add(
        int $recordId,
        int $recordedAt,
        string $method = 'accept_all',
        string $codes = 'necessary-statistics',
        int $storeId = 1,
        bool $test = false
    ): void {
        $this->records[] = [
            'record_id' => $recordId,
            'store_id' => $storeId,
            'method' => $method,
            'granted_codes' => $codes,
            'recorded_at' => $recordedAt,
            'is_test' => $test,
        ];
    }

    public function after(int $recordId, int $limit): array
    {
        $this->calls[] = [$recordId, $limit];
        if ($this->log !== null) {
            $this->log->steps[] = 'read';
        }
        if ($this->generated > 0) {
            $rows = [];
            $last = min($this->generated, $recordId + $limit);
            for ($id = $recordId + 1; $id <= $last; $id++) {
                $rows[] = [
                    'record_id' => $id,
                    'store_id' => 1,
                    'method' => 'accept_all',
                    'granted_codes' => 'necessary',
                    'recorded_at' => $this->generatedAt,
                    'is_test' => false,
                ];
            }

            return $rows;
        }

        $rows = array_values(array_filter(
            $this->records,
            static fn (array $row): bool => $row['record_id'] > $recordId
        ));
        usort($rows, static fn (array $a, array $b): int => $a['record_id'] <=> $b['record_id']);

        return array_slice($rows, 0, $limit);
    }
}
