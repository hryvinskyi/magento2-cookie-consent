<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreProviderInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListRowsInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Observation as ObservationResource;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Suggestion as SuggestionResource;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker as TrackerResource;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker as TrackerModel;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;

/**
 * Reads the inbox for the admin page from the observation table, the tracker table and the suggestion table
 *
 * A page joins each observation to the tracker it names and to the summary of its day counts since the period's
 * first day, so a page is one query whatever it holds. The order of a status is a value of a map, not a branch:
 * waiting with the names flagged before a choice first, then after a refusal, then the most sightings, then by the
 * last day seen; declared with the trackers nobody reviewed first, then by the time decided; ignored by the time
 * decided; newest first and the newer row first on a tie. The decision time is read as unix seconds; the
 * connection's time zone is UTC.
 *
 * The observed name is binary, so it is converted to text before it is lower-cased; a search is lower-cased the
 * same way and its `%`, `_` and `\` are escaped, so it matches only as written.
 *
 * @phpstan-import-type ListRow from ObservationListRowsInterface
 * @phpstan-import-type SuggestionRow from \Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionRowsInterface
 */
class ObservationListRows implements ObservationListRowsInterface
{
    /** The scope whose name the store as provider is searched by: the page has no other */
    private const DEFAULT_SCOPE = 0;

    private const OBSERVATION = 'observation';
    private const TRACKER = 'tracker';
    private const SUGGESTION = 'suggestion';
    private const SEEN = 'seen';

    /** The columns a page reads from the summary of the day counts */
    private const SEEN_SIGHTINGS = 'seen_sightings';
    private const SEEN_RANK = 'seen_rank';
    private const SEEN_STATES = 'seen_states';
    private const SEEN_STORE_IDS = 'seen_store_ids';

    /** What a LIKE would read as a wildcard or an escape, escaped to stand for itself */
    private const LIKE_ESCAPES = ['\\' => '\\\\', '%' => '\\%', '_' => '\\_'];

    /** The order of each status's rows, by the status's value */
    private const ORDER = [
        'waiting' => [
            self::SEEN_RANK . ' ASC',
            self::SEEN_SIGHTINGS . ' DESC',
            'observation.' . ObservationResource::LAST_SEEN_ON . ' DESC',
            'observation.' . ObservationResource::ID . ' DESC',
        ],
        'declared' => [
            'IF(tracker.' . TrackerModel::IS_REVIEWED . ' = 0, 0, 1) ASC',
            'observation.' . ObservationResource::DECIDED_AT . ' DESC',
            'observation.' . ObservationResource::ID . ' DESC',
        ],
        'ignored' => [
            'observation.' . ObservationResource::DECIDED_AT . ' DESC',
            'observation.' . ObservationResource::ID . ' DESC',
        ],
    ];

    /** The observation's columns a row carries */
    private const OBSERVATION_COLUMNS = [
        ObservationResource::ID,
        ObservationResource::STORAGE_KIND,
        ObservationResource::NAME,
        ObservationResource::STATUS,
        ObservationResource::EVIDENCE,
        ObservationResource::DAYS_SEEN,
        ObservationResource::FIRST_SEEN_ON,
        ObservationResource::LAST_SEEN_ON,
        ObservationResource::PATH,
        ObservationResource::INITIATOR,
        ObservationResource::TRACKER_ID,
        ObservationResource::IS_AUTO_BARRED,
        ObservationResource::DECIDED_BY,
    ];

    /** A suggestion's columns, read as the suggestion table stores them */
    private const SUGGESTION_COLUMNS = [
        SuggestionResource::OBSERVATION_ID,
        SuggestionResource::ADVISOR,
        SuggestionResource::CATEGORY_CODE,
        SuggestionResource::PATTERN,
        SuggestionResource::PROVIDER,
        SuggestionResource::PROVIDER_URL,
        SuggestionResource::PURPOSE,
        SuggestionResource::RETENTION,
        SuggestionResource::CONFIDENCE,
        SuggestionResource::IS_ESTIMATED,
    ];

    /**
     * @param ResourceConnection $resource
     * @param SightingSummarySelect $sightings
     * @param StoreProviderInterface $storeProvider
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly SightingSummarySelect $sightings,
        private readonly StoreProviderInterface $storeProvider
    ) {
    }

    /**
     * @inheritDoc
     */
    public function count(ObservationStatus $status, string $search, ?string $flaggedSince = null): int
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from([self::OBSERVATION => $this->table(ObservationResource::TABLE)], ['count' => 'COUNT(*)'])
            ->where(self::OBSERVATION . '.' . ObservationResource::STATUS . ' = ?', $status->value);
        $this->search($connection, $select, $search);
        $this->flagged($select, $flaggedSince !== null, $flaggedSince ?? '');
        $count = $connection->fetchOne($select);

        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * @inheritDoc
     */
    public function page(
        ObservationStatus $status,
        string $search,
        bool $flaggedOnly,
        string $since,
        int $offset,
        int $limit
    ): array {
        $connection = $this->resource->getConnection();
        $observation = self::OBSERVATION . '.';
        $tracker = self::TRACKER . '.';
        $seen = self::SEEN . '.';
        $select = $connection->select()
            ->from(
                [self::OBSERVATION => $this->table(ObservationResource::TABLE)],
                array_merge(
                    self::OBSERVATION_COLUMNS,
                    ['decided_on' => 'UNIX_TIMESTAMP(' . $observation . ObservationResource::DECIDED_AT . ')']
                )
            )
            ->joinLeft(
                [self::TRACKER => $this->table(TrackerResource::TABLE)],
                $tracker . TrackerModel::ID . ' = ' . $observation . ObservationResource::TRACKER_ID,
                [
                    'tracker_pattern' => TrackerModel::PATTERN,
                    'tracker_category_code' => TrackerModel::CATEGORY_CODE,
                    'tracker_provider' => TrackerModel::PROVIDER,
                    'tracker_is_reviewed' => TrackerModel::IS_REVIEWED,
                    'tracker_origin' => TrackerModel::ORIGIN,
                    'tracker_confidence' => TrackerModel::CONFIDENCE,
                    'tracker_found' => TrackerModel::ID,
                ]
            )
            ->joinLeft(
                [self::SEEN => $this->sightings->since($since)],
                $seen . SightingLedger::OBSERVATION_ID . ' = ' . $observation . ObservationResource::ID,
                [
                    self::SEEN_SIGHTINGS => 'COALESCE(' . $seen . SightingSummarySelect::SIGHTINGS . ', 0)',
                    self::SEEN_RANK => 'COALESCE(' . $seen . SightingSummarySelect::RANK . ', '
                        . $this->sightings->unflaggedRank() . ')',
                    self::SEEN_STATES => $seen . SightingSummarySelect::STATES,
                    self::SEEN_STORE_IDS => $seen . SightingSummarySelect::STORE_IDS,
                ]
            )
            ->where($observation . ObservationResource::STATUS . ' = ?', $status->value)
            ->order(self::ORDER[$status->value])
            ->limit($limit, $offset);
        $this->search($connection, $select, $search);
        $this->flagged($select, $flaggedOnly, $since);

        $rows = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (is_array($row)) {
                $rows[] = $this->listRow($row);
            }
        }

        return $rows;
    }

    /**
     * @inheritDoc
     */
    public function suggestions(array $observationIds): array
    {
        if ($observationIds === []) {
            return [];
        }
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table(SuggestionResource::TABLE), self::SUGGESTION_COLUMNS)
            ->where(SuggestionResource::OBSERVATION_ID . ' IN (?)', $observationIds)
            ->where(SuggestionResource::HAS_SUGGESTION . ' = ?', 1)
            ->order([SuggestionResource::OBSERVATION_ID . ' ASC', SuggestionResource::ADVISOR . ' ASC']);

        $suggestions = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $suggestions[$this->intOf($row[SuggestionResource::OBSERVATION_ID] ?? null)][] = $this->suggestion($row);
        }

        return $suggestions;
    }

    /**
     * Narrow the select to the observations the search matches; an empty search narrows nothing
     *
     * @param AdapterInterface $connection
     * @param Select $select
     * @param string $search
     * @return void
     */
    private function search(AdapterInterface $connection, Select $select, string $search): void
    {
        if ($search === '') {
            return;
        }
        $like = '%' . strtr(mb_strtolower($search, 'UTF-8'), self::LIKE_ESCAPES) . '%';
        $observation = self::OBSERVATION . '.';
        $suggestion = self::SUGGESTION . '.';
        $provider = $connection->select()
            ->from([self::SUGGESTION => $this->table(SuggestionResource::TABLE)], [SuggestionResource::OBSERVATION_ID])
            ->where($suggestion . SuggestionResource::OBSERVATION_ID . ' = ' . $observation . ObservationResource::ID)
            ->where($suggestion . SuggestionResource::HAS_SUGGESTION . ' = ?', 1)
            ->where($this->providerMatch($connection, $suggestion . SuggestionResource::PROVIDER, $search, $like));

        $select->where(
            $connection->quoteInto(
                'LOWER(CONVERT(' . $observation . ObservationResource::NAME . ' USING utf8mb4)) LIKE ?',
                $like
            )
            . ' OR '
            . $connection->quoteInto('LOWER(' . $observation . ObservationResource::INITIATOR . ') LIKE ?', $like)
            . ' OR EXISTS (' . $provider->assemble() . ')'
        );
    }

    /**
     * The condition a suggested provider meets for the search
     *
     * Its name holds the search; the store as provider matches by the name the store goes by in the default scope,
     * as the page shows it, never by how it is stored.
     *
     * @param AdapterInterface $connection
     * @param string $column
     * @param string $search
     * @param string $like
     * @return string
     */
    private function providerMatch(AdapterInterface $connection, string $column, string $search, string $like): string
    {
        $named = '(' . $connection->quoteInto($column . ' <> ?', TrackerInterface::PROVIDER_STORE)
            . ' AND ' . $connection->quoteInto('LOWER(' . $column . ') LIKE ?', $like) . ')';
        $storeName = mb_strtolower($this->storeProvider->name(self::DEFAULT_SCOPE), 'UTF-8');
        if ($storeName === '' || !str_contains($storeName, mb_strtolower($search, 'UTF-8'))) {
            return $named;
        }

        return '(' . $named . ' OR ' . $connection->quoteInto($column . ' = ?', TrackerInterface::PROVIDER_STORE) . ')';
    }

    /**
     * Narrow the select to the observations seen without consent since the day, when asked
     *
     * @param Select $select
     * @param bool $flaggedOnly
     * @param string $since
     * @return void
     */
    private function flagged(Select $select, bool $flaggedOnly, string $since): void
    {
        if (!$flaggedOnly) {
            return;
        }
        $select->where(
            $this->sightings->flaggedSince(self::OBSERVATION . '.' . ObservationResource::ID, $since)
        );
    }

    /**
     * A page row, typed
     *
     * @param array<mixed> $row
     * @return ListRow
     */
    private function listRow(array $row): array
    {
        $trackerId = $row[ObservationResource::TRACKER_ID] ?? null;
        $decidedOn = $row['decided_on'] ?? null;

        return [
            'observation' => [
                'observation_id' => $this->intOf($row[ObservationResource::ID] ?? null),
                'storage_kind' => $this->stringOf($row[ObservationResource::STORAGE_KIND] ?? null),
                'name' => $this->stringOf($row[ObservationResource::NAME] ?? null),
                'status' => $this->stringOf($row[ObservationResource::STATUS] ?? null),
                'evidence' => $this->stringOf($row[ObservationResource::EVIDENCE] ?? null),
                'days_seen' => $this->intOf($row[ObservationResource::DAYS_SEEN] ?? null),
                'first_seen_on' => $this->stringOf($row[ObservationResource::FIRST_SEEN_ON] ?? null),
                'last_seen_on' => $this->stringOf($row[ObservationResource::LAST_SEEN_ON] ?? null),
                'path' => $this->stringOf($row[ObservationResource::PATH] ?? null),
                'initiator' => $this->stringOf($row[ObservationResource::INITIATOR] ?? null),
                'tracker_id' => is_numeric($trackerId) ? (int) $trackerId : null,
                'is_auto_barred' => $this->intOf($row[ObservationResource::IS_AUTO_BARRED] ?? null) === 1,
            ],
            'decided_at' => is_numeric($decidedOn) ? (int) $decidedOn : null,
            'decided_by' => $this->stringOf($row[ObservationResource::DECIDED_BY] ?? null),
            'tracker' => ($row['tracker_found'] ?? null) === null ? null : [
                'pattern' => $this->stringOf($row['tracker_pattern'] ?? null),
                'category_code' => $this->stringOf($row['tracker_category_code'] ?? null),
                'provider' => $this->stringOf($row['tracker_provider'] ?? null),
                'is_reviewed' => $this->intOf($row['tracker_is_reviewed'] ?? null) === 1,
                'origin' => $this->stringOf($row['tracker_origin'] ?? null),
                'confidence' => is_numeric($row['tracker_confidence'] ?? null)
                    ? (float) $row['tracker_confidence']
                    : null,
            ],
            'sightings' => $this->intOf($row[self::SEEN_SIGHTINGS] ?? null),
            'states' => $this->listed($row[self::SEEN_STATES] ?? null),
            'store_ids' => $this->storeIds($row[self::SEEN_STORE_IDS] ?? null),
        ];
    }

    /**
     * The store view ids a listed column holds, in ascending order
     *
     * @param mixed $value
     * @return list<int>
     */
    private function storeIds(mixed $value): array
    {
        $ids = [];
        foreach ($this->listed($value) as $id) {
            if (ctype_digit($id)) {
                $ids[] = (int) $id;
            }
        }
        sort($ids);

        return $ids;
    }

    /**
     * The values of a listed column; none when it holds nothing
     *
     * @param mixed $value
     * @return list<string>
     */
    private function listed(mixed $value): array
    {
        return is_string($value) ? explode(SightingSummarySelect::SEPARATOR, $value) : [];
    }

    /**
     * A suggestion row, typed as the suggestion table's own reader types it
     *
     * @param array<mixed> $row
     * @return SuggestionRow
     */
    private function suggestion(array $row): array
    {
        $confidence = $row[SuggestionResource::CONFIDENCE] ?? null;

        return [
            'advisor' => $this->stringOf($row[SuggestionResource::ADVISOR] ?? null),
            'category_code' => $this->stringOf($row[SuggestionResource::CATEGORY_CODE] ?? null),
            'pattern' => $this->stringOf($row[SuggestionResource::PATTERN] ?? null),
            'provider' => $this->stringOf($row[SuggestionResource::PROVIDER] ?? null),
            'provider_url' => $this->stringOf($row[SuggestionResource::PROVIDER_URL] ?? null),
            'purpose' => $this->stringOf($row[SuggestionResource::PURPOSE] ?? null),
            'retention' => $this->stringOf($row[SuggestionResource::RETENTION] ?? null),
            'confidence' => is_numeric($confidence) ? (float) $confidence : -1.0,
            'is_estimated' => $this->intOf($row[SuggestionResource::IS_ESTIMATED] ?? null) === 1,
        ];
    }

    /**
     * The table's name with the installation's prefix
     *
     * @param string $table
     * @return string
     */
    private function table(string $table): string
    {
        return $this->resource->getTableName($table);
    }

    /**
     * A numeric column as an integer
     *
     * @param mixed $value
     * @return int
     */
    private function intOf(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * A text column as a string; null reads as empty
     *
     * @param mixed $value
     * @return string
     */
    private function stringOf(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
