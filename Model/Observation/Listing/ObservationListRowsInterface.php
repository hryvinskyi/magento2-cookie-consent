<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Listing;

use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationRowsInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionRowsInterface;

/**
 * The observation table as the inbox lists it: counted, paged in the tab's order, and the suggestions of a page
 *
 * Each method is one query. A search matches, without regard to letter case and as a part of the text, the
 * observed name, the host that wrote it, or the provider any stored suggestion names. Sightings are the day counts
 * since a given UTC day; flagged-only keeps the observations seen before a choice or after a refusal since that day.
 *
 * @phpstan-import-type ObservationRow from ObservationRowsInterface
 * @phpstan-import-type SuggestionRow from SuggestionRowsInterface
 * @phpstan-type ListTrackerRow array{
 *     pattern: string,
 *     category_code: string,
 *     provider: string,
 *     is_reviewed: bool,
 *     origin: string,
 *     confidence: float|null
 * }
 * @phpstan-type ListRow array{
 *     observation: ObservationRow,
 *     decided_at: int|null,
 *     decided_by: string,
 *     tracker: ListTrackerRow|null,
 *     sightings: int,
 *     states: list<string>,
 *     store_ids: list<int>
 * }
 */
interface ObservationListRowsInterface
{
    /**
     * How many observations are in the status and match the search; with a day, only those flagged since that day
     *
     * @param ObservationStatus $status
     * @param string $search trimmed; empty matches every one
     * @param string|null $flaggedSince YYYY-MM-DD; null counts flagged and unflagged alike
     * @return int
     */
    public function count(ObservationStatus $status, string $search, ?string $flaggedSince = null): int;

    /**
     * A slice of the observations in the status that match the search, in the status's order
     *
     * Each with its stamp, the tracker it was declared as, if that tracker exists, and its sightings since the day:
     * their sum, the state values seen (the empty one for an unknown state) and the store views, each listed once.
     * Waiting observations come flagged first — before a choice, then after a refusal — then the most sightings.
     *
     * @param ObservationStatus $status
     * @param string $search trimmed; empty matches every one
     * @param bool $flaggedOnly
     * @param string $since YYYY-MM-DD, the first day of the sightings
     * @param int $offset
     * @param int $limit
     * @return list<ListRow>
     */
    public function page(
        ObservationStatus $status,
        string $search,
        bool $flaggedOnly,
        string $since,
        int $offset,
        int $limit
    ): array;

    /**
     * The stored suggestions of these observations, by observation id, each observation's in advisor order
     *
     * @param list<int> $observationIds
     * @return array<int, list<SuggestionRow>>
     */
    public function suggestions(array $observationIds): array;
}
