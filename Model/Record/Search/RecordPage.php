<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Search;

use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordPageInterface;

/**
 * One page of a record search, as the search assembled it
 */
class RecordPage implements RecordPageInterface
{
    /**
     * @param list<ConsentRecordInterface> $records newest first
     * @param int $total
     * @param bool $totalCapped
     * @param int|null $nextBefore
     */
    public function __construct(
        private readonly array $records,
        private readonly int $total,
        private readonly bool $totalCapped,
        private readonly ?int $nextBefore = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getRecords(): array
    {
        return $this->records;
    }

    /**
     * @inheritDoc
     */
    public function getNextBefore(): ?int
    {
        return $this->nextBefore;
    }

    /**
     * @inheritDoc
     */
    public function getTotal(): int
    {
        return $this->total;
    }

    /**
     * @inheritDoc
     */
    public function isTotalCapped(): bool
    {
        return $this->totalCapped;
    }
}
