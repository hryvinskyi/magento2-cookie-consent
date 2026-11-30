<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake;

use Hryvinskyi\CookieConsent\Model\Statistics\WatermarkInterface;

/**
 * A watermark in memory that refuses a claim outside a transaction, as the database adapter does; it can be told to
 * fail right after a move, as a write that dies before its commit
 */
class WatermarkFake implements WatermarkInterface
{
    /**
     * @var bool
     */
    public bool $failAfterMove = false;

    /**
     * @var list<int>
     */
    public array $moves = [];

    public function __construct(private readonly StepLog $log, public int $value = 0)
    {
    }

    public function claim(): int
    {
        if (!$this->log->inTransaction) {
            throw new \LogicException('The watermark was claimed outside a transaction.');
        }
        $this->log->steps[] = 'claim';

        return $this->value;
    }

    public function moveTo(int $recordId): void
    {
        $this->log->steps[] = 'move';
        $this->value = $recordId;
        $this->moves[] = $recordId;
        if ($this->failAfterMove) {
            throw new \RuntimeException('The run died after moving the watermark.');
        }
    }
}
