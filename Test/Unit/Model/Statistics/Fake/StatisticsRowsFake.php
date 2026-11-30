<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake;

use Hryvinskyi\CookieConsent\Model\Statistics\StatisticsRowsInterface;

/**
 * Answers the rows the test sets, and keeps what each read asked for
 *
 * @phpstan-import-type StatisticsRow from StatisticsRowsInterface
 * @phpstan-import-type StoreStatisticsRow from StatisticsRowsInterface
 */
class StatisticsRowsFake implements StatisticsRowsInterface
{
    /**
     * @var list<array{string, string, string, int|null}> table, from, to, store
     */
    public array $reads = [];

    /**
     * @param list<StatisticsRow> $decisionRows
     * @param list<StatisticsRow> $grantRows
     * @param list<StoreStatisticsRow> $storeDecisionRows
     */
    public function __construct(
        public array $decisionRows = [],
        public array $grantRows = [],
        public array $storeDecisionRows = []
    ) {
    }

    public function decisions(string $from, string $to, ?int $storeId): array
    {
        $this->reads[] = ['decisions', $from, $to, $storeId];

        return $this->decisionRows;
    }

    public function grants(string $from, string $to, ?int $storeId): array
    {
        $this->reads[] = ['grants', $from, $to, $storeId];

        return $this->grantRows;
    }

    public function decisionsPerStore(string $from, string $to): array
    {
        $this->reads[] = ['decisionsPerStore', $from, $to, null];

        return $this->storeDecisionRows;
    }
}
