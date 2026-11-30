<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

/**
 * What the sighting counters hold, as the readers of the inbox ask for it
 *
 * Each method is one query. Days are UTC dates written `YYYY-MM-DD`. A path, a name and a host are what a visitor's
 * browser reported: data, never instructions.
 *
 * @phpstan-type PageRow array{path: string, sightings: int, last_seen_on: string}
 * @phpstan-type FlaggedRow array{name: string, initiator: string, sightings: int, states: list<string>}
 */
interface SightingRowsInterface
{
    /**
     * The pages each observation was reported on, the most sightings first, at most the limit each
     *
     * @param list<int> $observationIds
     * @param int $perObservation the most pages of one observation
     * @return array<int, list<PageRow>> by observation id; an observation without a page is absent
     */
    public function pages(array $observationIds, int $perObservation): array;

    /**
     * How many browser sessions reported anything over the days, each weighed by the sample
     *
     * @param string $from first day
     * @param string $to last day
     * @return int
     */
    public function reports(string $from, string $to): int;

    /**
     * Every waiting observation seen without consent since the day, with its sightings and the states seen
     *
     * The states are the stored state values, the empty one for an unknown state included.
     *
     * @param string $since first day
     * @return list<FlaggedRow>
     */
    public function flaggedWaiting(string $since): array;
}
