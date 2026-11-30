<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake;

use Hryvinskyi\CookieConsent\Model\Observation\SightingRowsInterface;

/**
 * Answers the rows a test gives and records every question as a query
 *
 * The pages are cut to the limit asked, as the database's reader does; the flagged rows are answered as given: the
 * grouping and the flag are the reader's, proved here, and the selection is the SQL's, proved against the database.
 *
 * @phpstan-import-type PageRow from SightingRowsInterface
 * @phpstan-import-type FlaggedRow from SightingRowsInterface
 */
class SightingRowsFake implements SightingRowsInterface
{
    /**
     * @var array<int, list<PageRow>>
     */
    public array $pageRows = [];

    /**
     * @var list<FlaggedRow>
     */
    public array $flaggedRows = [];

    /**
     * @var int
     */
    public int $reportCount = 0;

    /**
     * @var list<string>
     */
    public array $queries = [];

    public function pages(array $observationIds, int $perObservation): array
    {
        $this->queries[] = 'pages ' . implode(',', $observationIds) . ' ' . $perObservation;
        $pages = [];
        foreach ($observationIds as $id) {
            if (isset($this->pageRows[$id])) {
                $pages[$id] = array_slice($this->pageRows[$id], 0, $perObservation);
            }
        }

        return $pages;
    }

    public function reports(string $from, string $to): int
    {
        $this->queries[] = 'reports ' . $from . ' ' . $to;

        return $this->reportCount;
    }

    public function flaggedWaiting(string $since): array
    {
        $this->queries[] = 'flagged ' . $since;

        return $this->flaggedRows;
    }

    /**
     * A flagged row as the reader returns it
     *
     * @param string $name
     * @param string $initiator
     * @param int $sightings
     * @param list<string> $states
     * @return FlaggedRow
     */
    public static function flagged(string $name, string $initiator, int $sightings, array $states): array
    {
        return ['name' => $name, 'initiator' => $initiator, 'sightings' => $sightings, 'states' => $states];
    }
}
