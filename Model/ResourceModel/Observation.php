<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamp;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationRowsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\PruneRowsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\ReportRowsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\StatusRowsInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker as TrackerResource;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker as TrackerModel;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The observation table: one row per storage kind and name
 *
 * The name column is binary and compares byte by byte, so names that differ only in case are two names, as they are
 * to a browser and to the tracker matcher. The timestamps are the database's own.
 *
 * Every status change and every delete names the status it starts from, so two writers racing on one row cannot
 * both apply. The writes a sighting makes open no transaction and raise no error on a name another request stored
 * first: a new name is inserted with the duplicate ignored, and the caller asks again.
 *
 * A decision writes its stamp with the change it makes: the time as a UTC date and time (the connection's time zone
 * is UTC) and the admin user's name, empty when no person is named. A change back to waiting clears it.
 *
 * @phpstan-import-type ObservationRow from ObservationRowsInterface
 * @phpstan-import-type KnownRow from ObservationRowsInterface
 * @phpstan-import-type EvictionCandidate from ReportRowsInterface
 */
class Observation extends AbstractDb implements
    ObservationRowsInterface,
    ReportRowsInterface,
    StatusRowsInterface,
    PruneRowsInterface
{
    public const TABLE = 'hryvinskyi_cookie_consent_observation';

    public const ID = 'observation_id';
    public const STORAGE_KIND = 'storage_kind';
    public const NAME = 'name';
    public const STATUS = 'status';
    public const EVIDENCE = 'evidence';
    public const DAYS_SEEN = 'days_seen';
    public const FIRST_SEEN_ON = 'first_seen_on';
    public const LAST_SEEN_ON = 'last_seen_on';
    public const PATH = 'path';
    public const INITIATOR = 'initiator';
    public const TRACKER_ID = 'tracker_id';
    public const IS_AUTO_BARRED = 'is_auto_barred';
    public const DECIDED_AT = 'decided_at';
    public const DECIDED_BY = 'decided_by';

    private const STAMP_FORMAT = 'Y-m-d H:i:s';

    private const COLUMNS = [
        self::ID,
        self::STORAGE_KIND,
        self::NAME,
        self::STATUS,
        self::EVIDENCE,
        self::DAYS_SEEN,
        self::FIRST_SEEN_ON,
        self::LAST_SEEN_ON,
        self::PATH,
        self::INITIATOR,
        self::TRACKER_ID,
        self::IS_AUTO_BARRED,
    ];

    /**
     * Bind the resource to its table
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(self::TABLE, self::ID);
    }

    /**
     * @inheritDoc
     */
    public function byId(int $id): ?array
    {
        return $this->one($this->rowSelect()->where(self::ID . ' = ?', $id));
    }

    /**
     * @inheritDoc
     */
    public function byName(StorageKind $kind, string $name): ?array
    {
        return $this->one(
            $this->rowSelect()
                ->where(self::STORAGE_KIND . ' = ?', $kind->value)
                ->where(self::NAME . ' = ?', $name)
        );
    }

    /**
     * @inheritDoc
     */
    public function known(StorageKind $kind): array
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->getMainTable(), [self::NAME, self::LAST_SEEN_ON, self::EVIDENCE, self::STATUS])
            ->where(self::STORAGE_KIND . ' = ?', $kind->value);

        $known = [];
        foreach ($connection->fetchAll($select) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $known[] = [
                'name' => $this->stringOf($row[self::NAME] ?? null),
                'last_seen_on' => $this->stringOf($row[self::LAST_SEEN_ON] ?? null),
                'evidence' => $this->stringOf($row[self::EVIDENCE] ?? null),
                'status' => $this->stringOf($row[self::STATUS] ?? null),
            ];
        }

        return $known;
    }

    /**
     * @inheritDoc
     */
    public function inTransaction(): bool
    {
        return $this->connection()->getTransactionLevel() > 0;
    }

    /**
     * @inheritDoc
     */
    public function touch(StorageKind $kind, string $name, Evidence $evidence, string $day): bool
    {
        $connection = $this->connection();
        $earlier = $connection->quoteInto(self::LAST_SEEN_ON . ' < ?', $day);
        $server = $connection->quoteInto('?', Evidence::Server->value);
        $rises = $connection->quoteInto(self::EVIDENCE . ' = ?', Evidence::Browser->value)
            . ' AND ' . $connection->quoteInto('? = ', $evidence->value) . $server;

        // The columns are assigned in this order: the days seen are counted against the last day before it moves.
        return $connection->update(
            $this->getMainTable(),
            [
                self::DAYS_SEEN => $connection->getCheckSql($earlier, self::DAYS_SEEN . ' + 1', self::DAYS_SEEN),
                self::LAST_SEEN_ON => $connection->getGreatestSql(
                    [self::LAST_SEEN_ON, $connection->quoteInto('?', $day)]
                ),
                self::EVIDENCE => $connection->getCheckSql($rises, $server, self::EVIDENCE),
            ],
            [
                self::STORAGE_KIND . ' = ?' => $kind->value,
                self::NAME . ' = ?' => $name,
                '(' . $earlier . ') OR (' . $rises . ')',
            ]
        ) > 0;
    }

    /**
     * @inheritDoc
     */
    public function insert(
        StorageKind $kind,
        string $name,
        Evidence $evidence,
        string $day,
        string $path,
        string $initiator
    ): bool {
        // A name another request stored first is left as it is rather than raised: the update names a column with
        // its own value, so the database changes nothing and reports no row affected; the caller then reads that row.
        return $this->connection()->insertOnDuplicate(
            $this->getMainTable(),
            [
                self::STORAGE_KIND => $kind->value,
                self::NAME => $name,
                self::STATUS => ObservationStatus::Waiting->value,
                self::EVIDENCE => $evidence->value,
                self::DAYS_SEEN => 1,
                self::FIRST_SEEN_ON => $day,
                self::LAST_SEEN_ON => $day,
                self::PATH => $path,
                self::INITIATOR => $initiator,
            ],
            [self::STORAGE_KIND]
        ) === 1;
    }

    /**
     * @inheritDoc
     */
    public function removeWaiting(StorageKind $kind, string $name): bool
    {
        return $this->connection()->delete(
            $this->getMainTable(),
            [
                self::STORAGE_KIND . ' = ?' => $kind->value,
                self::NAME . ' = ?' => $name,
                self::STATUS . ' = ?' => ObservationStatus::Waiting->value,
            ]
        ) > 0;
    }

    /**
     * @inheritDoc
     */
    public function countWaiting(): int
    {
        $connection = $this->connection();
        $count = $connection->fetchOne(
            $connection->select()
                ->from($this->getMainTable(), ['waiting' => 'COUNT(*)'])
                ->where(self::STATUS . ' = ?', ObservationStatus::Waiting->value)
        );

        return $this->intOf($count);
    }

    /**
     * @inheritDoc
     */
    public function evictable(Evidence $evidence, ?int $maxDays): ?array
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->getMainTable(), [self::ID, self::STORAGE_KIND, self::NAME, self::DAYS_SEEN])
            ->where(self::STATUS . ' = ?', ObservationStatus::Waiting->value)
            ->where(self::EVIDENCE . ' = ?', $evidence->value)
            ->order(array_merge(
                $maxDays === null ? [self::DAYS_SEEN . ' ASC'] : [],
                [self::LAST_SEEN_ON . ' ASC', self::ID . ' ASC']
            ))
            ->limit(1);
        if ($maxDays !== null) {
            $select->where(self::DAYS_SEEN . ' <= ?', $maxDays);
        }
        $row = $connection->fetchRow($select);
        if (!is_array($row)) {
            return null;
        }

        return [
            'observation_id' => $this->intOf($row[self::ID] ?? null),
            'storage_kind' => $this->stringOf($row[self::STORAGE_KIND] ?? null),
            'name' => $this->stringOf($row[self::NAME] ?? null),
            'days_seen' => $this->intOf($row[self::DAYS_SEEN] ?? null),
        ];
    }

    /**
     * @inheritDoc
     */
    public function evict(int $id): bool
    {
        return $this->deleteWaiting($id);
    }

    /**
     * @inheritDoc
     */
    public function openTransaction(): void
    {
        $this->connection()->beginTransaction();
    }

    /**
     * @inheritDoc
     */
    public function commitTransaction(): void
    {
        $this->connection()->commit();
    }

    /**
     * @inheritDoc
     */
    public function rollBackTransaction(): void
    {
        $this->connection()->rollBack();
    }

    /**
     * @inheritDoc
     */
    public function markDeclared(int $id, int $trackerId, DecisionStamp $stamp): bool
    {
        return $this->changeStatus(
            $id,
            ObservationStatus::Waiting,
            [self::STATUS => ObservationStatus::Declared->value, self::TRACKER_ID => $trackerId] + $this->stamp($stamp)
        );
    }

    /**
     * @inheritDoc
     */
    public function markIgnored(int $id, DecisionStamp $stamp): bool
    {
        return $this->changeStatus(
            $id,
            ObservationStatus::Waiting,
            [self::STATUS => ObservationStatus::Ignored->value, self::IS_AUTO_BARRED => 1] + $this->stamp($stamp)
        );
    }

    /**
     * @inheritDoc
     */
    public function markRestored(int $id): bool
    {
        return $this->changeStatus(
            $id,
            ObservationStatus::Ignored,
            [self::STATUS => ObservationStatus::Waiting->value, self::DECIDED_AT => null, self::DECIDED_BY => '']
        );
    }

    /**
     * @inheritDoc
     */
    public function stampDeclaredAs(int $trackerId, DecisionStamp $stamp): void
    {
        $this->connection()->update(
            $this->getMainTable(),
            $this->stamp($stamp),
            [self::TRACKER_ID . ' = ?' => $trackerId, self::STATUS . ' = ?' => ObservationStatus::Declared->value]
        );
    }

    /**
     * @inheritDoc
     */
    public function lockDeclaredAs(int $trackerId): ?int
    {
        $connection = $this->connection();
        $select = $connection->select()
            ->from(['observation' => $this->getMainTable()], [self::ID])
            ->join(
                ['tracker' => $this->getTable(TrackerResource::TABLE)],
                'tracker.' . TrackerModel::ID . ' = observation.' . self::TRACKER_ID,
                []
            )
            ->where('observation.' . self::TRACKER_ID . ' = ?', $trackerId)
            ->where('observation.' . self::STATUS . ' = ?', ObservationStatus::Declared->value)
            ->where('tracker.' . TrackerModel::IS_REVIEWED . ' = ?', 0)
            ->order('observation.' . self::ID . ' ASC')
            ->limit(1)
            ->forUpdate(true);
        $id = $connection->fetchOne($select);

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * @inheritDoc
     */
    public function markReopened(int $id, int $trackerId): bool
    {
        return $this->connection()->update(
            $this->getMainTable(),
            [
                self::STATUS => ObservationStatus::Waiting->value,
                self::TRACKER_ID => null,
                self::IS_AUTO_BARRED => 1,
                self::DECIDED_AT => null,
                self::DECIDED_BY => '',
            ],
            [
                self::ID . ' = ?' => $id,
                self::STATUS . ' = ?' => ObservationStatus::Declared->value,
                self::TRACKER_ID . ' = ?' => $trackerId,
            ]
        ) > 0;
    }

    /**
     * @inheritDoc
     */
    public function deleteWaiting(int $id): bool
    {
        return $this->connection()->delete(
            $this->getMainTable(),
            [self::ID . ' = ?' => $id, self::STATUS . ' = ?' => ObservationStatus::Waiting->value]
        ) > 0;
    }

    /**
     * @inheritDoc
     */
    public function deleteWaitingSeenBefore(string $day, int $limit): int
    {
        $connection = $this->connection();
        $ids = $connection->fetchCol(
            $connection->select()
                ->from($this->getMainTable(), [self::ID])
                ->where(self::STATUS . ' = ?', ObservationStatus::Waiting->value)
                ->where(self::LAST_SEEN_ON . ' < ?', $day)
                ->order(self::ID . ' ASC')
                ->limit($limit)
        );

        return $this->deleteIds($ids, ObservationStatus::Waiting);
    }

    /**
     * @inheritDoc
     */
    public function deleteServedDeclared(string $decidedBefore, int $limit): int
    {
        $connection = $this->connection();
        $trackers = $this->getTable(TrackerResource::TABLE);
        $select = $connection->select()
            ->from(['observation' => $this->getMainTable()], [self::ID])
            ->joinLeft(
                ['tracker' => $trackers],
                'tracker.' . TrackerModel::ID . ' = observation.' . self::TRACKER_ID,
                []
            )
            ->where('observation.' . self::STATUS . ' = ?', ObservationStatus::Declared->value)
            ->where(
                'tracker.' . TrackerModel::ID . ' IS NULL OR tracker.' . TrackerModel::IS_REVIEWED . ' = 1'
            )
            ->where(
                'observation.' . self::DECIDED_AT . ' IS NULL OR observation.' . self::DECIDED_AT . ' < ?',
                $decidedBefore
            )
            ->order('observation.' . self::ID . ' ASC')
            ->limit($limit);

        return $this->deleteIds($connection->fetchCol($select), ObservationStatus::Declared);
    }

    /**
     * Change the row's columns if it is in the status the change starts from
     *
     * @param int $id
     * @param ObservationStatus $from
     * @param array<string,int|string|null> $columns
     * @return bool whether the row changed
     */
    private function changeStatus(int $id, ObservationStatus $from, array $columns): bool
    {
        return $this->connection()->update(
            $this->getMainTable(),
            $columns,
            [self::ID . ' = ?' => $id, self::STATUS . ' = ?' => $from->value]
        ) > 0;
    }

    /**
     * The columns a decision's stamp writes
     *
     * @param DecisionStamp $stamp
     * @return array{decided_at: string, decided_by: string}
     */
    private function stamp(DecisionStamp $stamp): array
    {
        return [
            self::DECIDED_AT => gmdate(self::STAMP_FORMAT, $stamp->getDecidedAt()),
            self::DECIDED_BY => $stamp->getActor(),
        ];
    }

    /**
     * Delete the rows with these ids that are still in the status
     *
     * @param array<mixed> $ids
     * @param ObservationStatus $status
     * @return int how many were deleted
     */
    private function deleteIds(array $ids, ObservationStatus $status): int
    {
        $ids = array_values(array_map(fn (mixed $id): int => $this->intOf($id), $ids));
        if ($ids === []) {
            return 0;
        }

        return $this->connection()->delete(
            $this->getMainTable(),
            [self::ID . ' IN (?)' => $ids, self::STATUS . ' = ?' => $status->value]
        );
    }

    /**
     * A select of every column of the table
     *
     * @return Select
     */
    private function rowSelect(): Select
    {
        return $this->connection()->select()->from($this->getMainTable(), self::COLUMNS)->limit(1);
    }

    /**
     * The one row the select finds, typed
     *
     * @param Select $select
     * @return ObservationRow|null
     */
    private function one(Select $select): ?array
    {
        $row = $this->connection()->fetchRow($select);
        if (!is_array($row)) {
            return null;
        }
        $trackerId = $row[self::TRACKER_ID] ?? null;

        return [
            'observation_id' => $this->intOf($row[self::ID] ?? null),
            'storage_kind' => $this->stringOf($row[self::STORAGE_KIND] ?? null),
            'name' => $this->stringOf($row[self::NAME] ?? null),
            'status' => $this->stringOf($row[self::STATUS] ?? null),
            'evidence' => $this->stringOf($row[self::EVIDENCE] ?? null),
            'days_seen' => $this->intOf($row[self::DAYS_SEEN] ?? null),
            'first_seen_on' => $this->stringOf($row[self::FIRST_SEEN_ON] ?? null),
            'last_seen_on' => $this->stringOf($row[self::LAST_SEEN_ON] ?? null),
            'path' => $this->stringOf($row[self::PATH] ?? null),
            'initiator' => $this->stringOf($row[self::INITIATOR] ?? null),
            'tracker_id' => is_numeric($trackerId) ? (int) $trackerId : null,
            'is_auto_barred' => (bool) $this->intOf($row[self::IS_AUTO_BARRED] ?? null),
        ];
    }

    /**
     * The connection the observation table lives on
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->getConnection()
            ?: throw new \LogicException('The cookie consent observation table has no database connection.');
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
