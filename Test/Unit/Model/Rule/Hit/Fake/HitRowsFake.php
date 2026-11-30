<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake;

use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitRowsInterface;

/**
 * Answers the hit counters from what a test sets, and records each query with its days
 *
 * @phpstan-import-type HitTotals from HitRowsInterface
 * @phpstan-import-type SeenRow from HitRowsInterface
 */
class HitRowsFake implements HitRowsInterface
{
    /**
     * @var list<string>
     */
    public array $queries = [];

    /**
     * @param array<int, HitTotals> $hits
     * @param HitTotals $reports
     * @param array<int, list<SeenRow>> $seen
     */
    public function __construct(
        public array $hits = [],
        public array $reports = ['period' => 0, 'stale' => 0],
        public array $seen = []
    ) {
    }

    public function hits(string $periodFrom, string $staleFrom): array
    {
        $this->queries[] = 'hits ' . $periodFrom . ' ' . $staleFrom;

        return $this->hits;
    }

    public function reports(string $periodFrom, string $staleFrom): array
    {
        $this->queries[] = 'reports ' . $periodFrom . ' ' . $staleFrom;

        return $this->reports;
    }

    public function seen(string $since): array
    {
        $this->queries[] = 'seen ' . $since;

        return $this->seen;
    }
}
