<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake;

use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitPruneRowsInterface;

/**
 * Deletes from counts a test sets, a batch at a time, and records each delete with its day and limit
 */
class HitPruneRowsFake implements HitPruneRowsInterface
{
    /**
     * @var list<string>
     */
    public array $deletes = [];

    public function __construct(public int $hits = 0, public int $reports = 0, public int $seen = 0)
    {
    }

    public function deleteHitsBefore(string $day, int $limit): int
    {
        $this->deletes[] = 'hits ' . $day . ' ' . $limit;

        return $this->take($this->hits, $limit);
    }

    public function deleteReportsBefore(string $day, int $limit): int
    {
        $this->deletes[] = 'reports ' . $day . ' ' . $limit;

        return $this->take($this->reports, $limit);
    }

    public function deleteSeenBefore(string $day, int $limit): int
    {
        $this->deletes[] = 'seen ' . $day . ' ' . $limit;

        return $this->take($this->seen, $limit);
    }

    private function take(int &$left, int $limit): int
    {
        $taken = min($left, $limit);
        $left -= $taken;

        return $taken;
    }
}
