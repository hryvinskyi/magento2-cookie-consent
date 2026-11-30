<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Listing;

use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListRowsInterface;

/**
 * The list's reads answered from rows the test gives, in the order it gives them; counts every call as a query
 *
 * The status, search, flagged filter and first day are kept as asked, not applied: the order, the matching and the
 * flags are the SQL's, proved against the database.
 *
 * @phpstan-import-type ListRow from ObservationListRowsInterface
 * @phpstan-import-type ListTrackerRow from ObservationListRowsInterface
 * @phpstan-import-type ObservationRow from \Hryvinskyi\CookieConsent\Model\Observation\ObservationRowsInterface
 * @phpstan-import-type SuggestionRow from \Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionRowsInterface
 */
class ListRowsFake implements ObservationListRowsInterface
{
    /**
     * @var list<ListRow>
     */
    public array $rows = [];

    /**
     * @var array<int, list<SuggestionRow>>
     */
    public array $suggestionRows = [];

    /**
     * @var int
     */
    public int $total = 0;

    /**
     * @var list<string>
     */
    public array $queries = [];

    /**
     * The first day of the sightings each page was asked with
     *
     * @var list<string>
     */
    public array $since = [];

    public function count(ObservationStatus $status, string $search, ?string $flaggedSince = null): int
    {
        $this->queries[] = 'count ' . $status->value . ' ' . $search
            . ($flaggedSince === null ? '' : ' flagged since ' . $flaggedSince);

        return $this->total;
    }

    public function page(
        ObservationStatus $status,
        string $search,
        bool $flaggedOnly,
        string $since,
        int $offset,
        int $limit
    ): array {
        $this->queries[] = 'page ' . $status->value . ' ' . $offset . ' ' . $limit . ($flaggedOnly ? ' flagged' : '');
        $this->since[] = $since;

        return array_slice($this->rows, 0, $limit);
    }

    public function suggestions(array $observationIds): array
    {
        $this->queries[] = 'suggestions ' . implode(',', $observationIds);

        return array_intersect_key($this->suggestionRows, array_flip($observationIds));
    }

    /**
     * A row as the page query returns it
     *
     * @param int $id
     * @param string $name
     * @param array<string, mixed> $observation columns of the observation to set
     * @param ListTrackerRow|null $tracker
     * @param int|null $decidedAt
     * @param string $decidedBy
     * @param int $sightings
     * @param list<string> $states
     * @param list<int> $storeIds
     * @return ListRow
     */
    public static function row(
        int $id,
        string $name,
        array $observation = [],
        ?array $tracker = null,
        ?int $decidedAt = null,
        string $decidedBy = '',
        int $sightings = 0,
        array $states = [],
        array $storeIds = []
    ): array {
        $columns = [
            'observation_id' => $id,
            'storage_kind' => 'cookie',
            'name' => $name,
            'status' => 'waiting',
            'evidence' => 'browser',
            'days_seen' => 2,
            'first_seen_on' => '2026-11-09',
            'last_seen_on' => '2026-11-14',
            'path' => '/',
            'initiator' => '',
            'tracker_id' => null,
            'is_auto_barred' => false,
        ];
        foreach ($observation as $column => $value) {
            $columns[$column] = $value;
        }
        /** @var ObservationRow $columns */

        return [
            'observation' => $columns,
            'decided_at' => $decidedAt,
            'decided_by' => $decidedBy,
            'tracker' => $tracker,
            'sightings' => $sightings,
            'states' => $states,
            'store_ids' => $storeIds,
        ];
    }

    /**
     * A stored suggestion as the suggestion query returns it
     *
     * @return SuggestionRow
     */
    public static function suggestion(
        string $advisor,
        string $pattern,
        string $category = 'statistics',
        float $confidence = 1.0,
        string $provider = ''
    ): array {
        return [
            'advisor' => $advisor,
            'category_code' => $category,
            'pattern' => $pattern,
            'provider' => $provider,
            'provider_url' => '',
            'purpose' => 'Counts visits.',
            'retention' => '1 year',
            'confidence' => $confidence,
            'is_estimated' => $advisor !== 'catalog',
        ];
    }
}
