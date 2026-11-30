<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake;

use Hryvinskyi\CookieConsent\Model\Statistics\StatisticsLedgerInterface;

/**
 * The two statistics in memory, keyed `day|store|key`, with a transaction that also covers the watermark it is
 * given, as the default connection covers the watermark's table
 */
class LedgerFake implements StatisticsLedgerInterface
{
    /**
     * @var array<string, int>
     */
    public array $decisions = [];

    /**
     * @var array<string, int>
     */
    public array $grants = [];

    /**
     * @var int
     */
    public int $transactions = 0;

    /**
     * @var int
     */
    public int $rollbacks = 0;

    public function __construct(private readonly StepLog $log, private readonly WatermarkFake $watermark)
    {
    }

    public function transactionally(callable $work): int
    {
        $decisions = $this->decisions;
        $grants = $this->grants;
        $watermark = $this->watermark->value;
        $this->log->inTransaction = true;
        $this->log->steps[] = 'begin';
        $this->transactions++;
        try {
            $result = $work();
            $this->log->steps[] = 'commit';

            return $result;
        } catch (\Throwable $exception) {
            $this->decisions = $decisions;
            $this->grants = $grants;
            $this->watermark->value = $watermark;
            $this->rollbacks++;
            $this->log->steps[] = 'rollback';
            throw $exception;
        } finally {
            $this->log->inTransaction = false;
        }
    }

    public function addDecisions(array $increments): void
    {
        $this->assertInTransaction();
        $this->log->steps[] = 'decisions';
        foreach ($increments as $increment) {
            $key = $increment['day'] . '|' . $increment['store_id'] . '|' . $increment['method'];
            $this->decisions[$key] = ($this->decisions[$key] ?? 0) + $increment['count'];
        }
    }

    public function addGrants(array $increments): void
    {
        $this->assertInTransaction();
        $this->log->steps[] = 'grants';
        foreach ($increments as $increment) {
            $key = $increment['day'] . '|' . $increment['store_id'] . '|' . $increment['category_code'];
            $this->grants[$key] = ($this->grants[$key] ?? 0) + $increment['count'];
        }
    }

    /**
     * How many decisions all rows hold together
     *
     * @return int
     */
    public function totalDecisions(): int
    {
        return array_sum($this->decisions);
    }

    private function assertInTransaction(): void
    {
        if (!$this->log->inTransaction) {
            throw new \LogicException('An increment was written outside the transaction.');
        }
    }
}
