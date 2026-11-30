<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake;

use Hryvinskyi\CookieConsent\Model\Observation\SightingPruneRowsInterface;

/**
 * Sighting counts as a test seeds them, by the day each was counted or last seen; deletes the oldest first, up to
 * each batch's limit, and records every batch it was asked for
 */
class SightingPruneRowsFake implements SightingPruneRowsInterface
{
    /**
     * The days of the day counts, one entry a count
     *
     * @var list<string>
     */
    public array $days = [];

    /**
     * The last days of the page counts, one entry a count
     *
     * @var list<string>
     */
    public array $pages = [];

    /**
     * @var list<string>
     */
    public array $batches = [];

    public function deleteDaysBefore(string $day, int $limit): int
    {
        $this->batches[] = 'days before ' . $day;

        return $this->deleteBefore($this->days, $day, $limit);
    }

    public function deletePagesSeenBefore(string $day, int $limit): int
    {
        $this->batches[] = 'pages before ' . $day;

        return $this->deleteBefore($this->pages, $day, $limit);
    }

    /**
     * @param list<string> $rows
     * @param string $day
     * @param int $limit
     * @return int
     */
    private function deleteBefore(array &$rows, string $day, int $limit): int
    {
        sort($rows);
        $deleted = 0;
        $kept = [];
        foreach ($rows as $row) {
            if ($row < $day && $deleted < $limit) {
                ++$deleted;
                continue;
            }
            $kept[] = $row;
        }
        $rows = $kept;

        return $deleted;
    }
}
