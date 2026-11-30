<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Api\DeclarationChangesInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker as TrackerResource;
use Hryvinskyi\CookieConsent\Model\ResourceModel\TrackerChange;
use Hryvinskyi\CookieConsent\Model\Tracker\ChangeJournal;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerRepository;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker\Fixture\FailingChangeJournalRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker\Fixture\PatternBlindTrackerResource;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker\Fixture\TrackerTableRows;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The tracker repository journals its writes inside their transaction: one row per committed save that changes what
 * a visitor reads and per delete, none for a refused or failed write
 */
#[DbIsolation(true)]
class TrackerChangeJournalTest extends TestCase
{
    private const FAILING_PATTERN = '_cc_journal_failing';

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    public function testSavingANewTrackerWritesOneAddedRowUnderTheCurrentRevision(): void
    {
        $before = $this->journalRows();

        $saved = $this->repository()->save(
            $this->factory()->manual('_cc_journal_new', StorageKind::Cookie, 'statistics')
        );

        self::assertSame(
            [[$saved->getId(), 'cookie', '_cc_journal_new', 'added', $this->revision()->current()]],
            $this->newRows($before)
        );
    }

    public function testARefusedSaveWritesNoRow(): void
    {
        $before = $this->journalRows();

        try {
            $this->repository()->save(
                $this->factory()->manual('_cc_journal_refused', StorageKind::Cookie, 'nowhere')
            );
            self::fail('A tracker of an unknown category was saved.');
        } catch (TrackerRuleException) {
            self::assertSame([], $this->newRows($before));
        }
    }

    public function testASaveTheDatabaseRefusesLeavesNoRow(): void
    {
        $this->repository()->save($this->factory()->manual('_cc_journal_race', StorageKind::Cookie, 'statistics'));
        $before = $this->journalRows();
        $repository = $this->objectManager->create(
            TrackerRepository::class,
            ['resource' => $this->objectManager->create(PatternBlindTrackerResource::class)]
        );
        self::assertInstanceOf(TrackerRepository::class, $repository);

        try {
            $repository->save($this->factory()->manual('_cc_journal_race', StorageKind::Cookie, 'marketing'));
            self::fail('The duplicate pattern was stored.');
        } catch (TrackerRuleException) {
            self::assertSame([], $this->newRows($before), 'The journal row is rolled back with the save.');
        }
    }

    /**
     * Runs without the isolating transaction: inside it the repository's transaction is nested, and a nested
     * rollback only marks the outer transaction, so the insert would stay visible and prove nothing. Here the
     * repository's transaction is the outermost one, as in production, and its rollback is real. Whatever the test
     * stores carries the test pattern and is removed afterwards.
     */
    #[DbIsolation(false)]
    public function testAJournalWriteThatFailsFailsTheSave(): void
    {
        $trackers = $this->objectManager->get(TrackerTableRows::class);
        self::assertInstanceOf(TrackerTableRows::class, $trackers);
        $this->removeTracker($trackers, self::FAILING_PATTERN);
        $connection = $trackers->connection();
        self::assertSame(0, $connection->getTransactionLevel(), 'No transaction encloses the save.');
        $count = $trackers->trackers();
        $repository = $this->objectManager->create(
            TrackerRepository::class,
            [
                'journal' => $this->objectManager->create(
                    ChangeJournal::class,
                    ['rows' => $this->objectManager->create(FailingChangeJournalRows::class)]
                ),
            ]
        );
        self::assertInstanceOf(TrackerRepository::class, $repository);

        try {
            $repository->save($this->factory()->manual(self::FAILING_PATTERN, StorageKind::Cookie, 'statistics'));
            self::fail('The tracker was saved without its journal row.');
        } catch (CouldNotSaveException) {
            self::assertSame(0, $connection->getTransactionLevel(), 'The save\'s transaction is closed.');
            self::assertSame($count, $trackers->trackers(), 'The tracker is rolled back with the journal.');
            self::assertNull($this->repository()->find(StorageKind::Cookie, self::FAILING_PATTERN));
        } finally {
            $this->removeTracker($trackers, self::FAILING_PATTERN);
        }
    }

    public function testATextOnlyEditIsJournaledAndMarkingReviewedIsNot(): void
    {
        $saved = $this->repository()->save(
            $this->factory()
                ->known('_cc_journal_text', StorageKind::Cookie, 'statistics', '', '', 'Counts', '', false, false)
        );
        $id = $saved->getId();
        self::assertNotNull($id);
        $before = $this->journalRows();

        $this->repository()->save($this->repository()->getById($id)->markReviewed());
        self::assertSame([], $this->newRows($before), 'Marking a tracker reviewed changes nothing a visitor reads.');

        $this->repository()->save($this->repository()->getById($id)->setText($this->defaultStoreId(), 'Zählt', ''));
        self::assertSame(
            [[$id, 'cookie', '_cc_journal_text', 'edited', $this->revision()->current()]],
            $this->newRows($before)
        );
    }

    public function testADeleteLeavesARemovedRowThatOutlivesTheTracker(): void
    {
        $id = $this->repository()->save(
            $this->factory()->manual('_cc_journal_gone', StorageKind::LocalStorage, 'statistics')
        )->getId();
        self::assertNotNull($id);
        $before = $this->journalRows();

        $this->repository()->deleteById($id);

        self::assertSame(
            [[$id, 'local_storage', '_cc_journal_gone', 'removed', $this->revision()->current()]],
            $this->newRows($before)
        );
    }

    public function testTheChangesNetPerTrackerAndAreEmptyAfterARevisionRaise(): void
    {
        $added = $this->repository()->save(
            $this->factory()->manual('_cc_journal_net_added', StorageKind::Cookie, 'statistics')
        );
        $addedId = $added->getId();
        self::assertNotNull($addedId);
        $this->repository()->save($this->repository()->getById($addedId)->setText(0, 'Counts visits', ''));
        $gone = $this->repository()->save(
            $this->factory()->manual('_cc_journal_net_gone', StorageKind::Cookie, 'statistics')
        )->getId();
        self::assertNotNull($gone);
        $this->repository()->deleteById($gone);

        $changes = $this->changes()->sinceCurrentRevision();
        self::assertSame(TrackerChangeKind::Added, $changes->changeOf($addedId));
        self::assertNull($changes->changeOf($gone));
        self::assertSame(
            [],
            array_values(array_filter(
                $changes->getChanges(),
                static fn ($change): bool => $change->getPattern() === '_cc_journal_net_gone'
            )),
            'A tracker added and removed under one revision is not a change.'
        );

        $this->revision()->raise(RevisionCause::Manual, 'Journal test');

        $after = $this->changes()->sinceCurrentRevision();
        self::assertSame([], $after->getChanges());
        self::assertSame(0, $after->count(TrackerChangeKind::Added));
    }

    /**
     * Every journal row as tracker id, kind, pattern, change and revision, by change id
     *
     * @return array<int, array{0: int|null, 1: string, 2: string, 3: string, 4: int}>
     */
    private function journalRows(): array
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $connection = $resource->getConnection();
        $rows = [];
        foreach ($connection->fetchAll(
            $connection->select()->from($resource->getTableName(TrackerChange::TABLE))->order(TrackerChange::ID)
        ) as $row) {
            self::assertIsArray($row);
            $trackerId = $row[TrackerChange::TRACKER_ID] ?? null;
            $changeId = $row[TrackerChange::ID] ?? null;
            $revision = $row[TrackerChange::REVISION] ?? null;
            self::assertIsNumeric($changeId);
            self::assertIsNumeric($revision);
            $rows[(int) $changeId] = [
                is_numeric($trackerId) ? (int) $trackerId : null,
                $this->text($row[TrackerChange::STORAGE_KIND] ?? null),
                $this->text($row[TrackerChange::PATTERN] ?? null),
                $this->text($row[TrackerChange::CHANGE_KIND] ?? null),
                (int) $revision,
            ];
        }

        return $rows;
    }

    /**
     * The journal rows written since the snapshot
     *
     * @param array<int, array{0: int|null, 1: string, 2: string, 3: string, 4: int}> $before
     * @return list<array{0: int|null, 1: string, 2: string, 3: string, 4: int}>
     */
    private function newRows(array $before): array
    {
        return array_values(array_diff_key($this->journalRows(), $before));
    }

    /**
     * Delete the tracker of the pattern, its texts going with it, should an earlier run have left it
     *
     * @param TrackerTableRows $trackers
     * @param string $pattern
     * @return void
     */
    private function removeTracker(TrackerTableRows $trackers, string $pattern): void
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $trackers->connection()->delete(
            $resource->getTableName(TrackerResource::TABLE),
            ['pattern = ?' => $pattern]
        );
    }

    private function text(mixed $value): string
    {
        self::assertIsString($value);

        return $value;
    }

    private function defaultStoreId(): int
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }

    private function changes(): DeclarationChangesInterface
    {
        $changes = $this->objectManager->get(DeclarationChangesInterface::class);
        self::assertInstanceOf(DeclarationChangesInterface::class, $changes);

        return $changes;
    }

    private function revision(): PolicyRevisionInterface
    {
        $revision = $this->objectManager->get(PolicyRevisionInterface::class);
        self::assertInstanceOf(PolicyRevisionInterface::class, $revision);

        return $revision;
    }

    private function repository(): TrackerRepositoryInterface
    {
        $repository = $this->objectManager->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $repository);

        return $repository;
    }

    private function factory(): TrackerFactoryInterface
    {
        $factory = $this->objectManager->get(TrackerFactoryInterface::class);
        self::assertInstanceOf(TrackerFactoryInterface::class, $factory);

        return $factory;
    }
}
