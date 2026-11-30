<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\PrunerInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The prune deletes what the inbox no longer needs and keeps what a person or an undo may still need, against the
 * real tables
 *
 * The prune opens no transaction, so every row it deletes and every tracker the test saves is rolled back with the
 * test's own transaction; the announced policy change is flushed afterwards.
 */
#[DbIsolation(true)]
class PrunerTest extends TestCase
{
    private const PREFIX = ObservationTableRows::PREFIX;

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var ObservationTableRows
     */
    private ObservationTableRows $rows;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $rows = $this->objectManager->get(ObservationTableRows::class);
        self::assertInstanceOf(ObservationTableRows::class, $rows);
        $this->rows = $rows;
    }

    protected function tearDown(): void
    {
        $change = $this->objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);
        $change->flush();
    }

    public function testOldWaitingAndServedDeclaredRowsGoTheRestStays(): void
    {
        $longAgo = gmdate('Y-m-d', time() - 60 * 86400);
        $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'old', ['last_seen_on' => $longAgo]);
        $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'fresh');
        $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'ignored', [
            'status' => 'ignored',
            'last_seen_on' => $longAgo,
        ]);
        $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'unreviewed', [
            'status' => 'declared',
            'tracker_id' => $this->tracker(self::PREFIX . 'unreviewed', false),
            'last_seen_on' => $longAgo,
        ]);
        $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'reviewed', [
            'status' => 'declared',
            'tracker_id' => $this->tracker(self::PREFIX . 'reviewed', true),
        ]);
        $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'tracker_gone', [
            'status' => 'declared',
            'tracker_id' => null,
        ]);

        $pruner = $this->objectManager->get(PrunerInterface::class);
        self::assertInstanceOf(PrunerInterface::class, $pruner);
        self::assertGreaterThanOrEqual(3, $pruner->prune());

        self::assertNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'old'));
        self::assertNotNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'fresh'));
        self::assertNotNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'ignored'));
        self::assertNotNull(
            $this->rows->row(StorageKind::Cookie, self::PREFIX . 'unreviewed'),
            'A declared row whose tracker is not reviewed is what an undo returns to.'
        );
        self::assertNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'reviewed'));
        self::assertNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'tracker_gone'));
    }

    public function testADeclaredRowIsKeptForTheKeptDaysAfterItWasDecidedAndWhileItsTrackerIsNotReviewed(): void
    {
        $settings = $this->objectManager->get(ObservationSettingsInterface::class);
        self::assertInstanceOf(ObservationSettingsInterface::class, $settings);
        $keep = $settings->getKeepDays() * 86400;
        $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'decided_recently', [
            'status' => 'declared',
            'tracker_id' => $this->tracker(self::PREFIX . 'decided_recently', true),
            'decided_at' => gmdate('Y-m-d H:i:s', time() - $keep + 3600),
            'decided_by' => 'admin',
        ]);
        $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'decided_long_ago', [
            'status' => 'declared',
            'tracker_id' => $this->tracker(self::PREFIX . 'decided_long_ago', true),
            'decided_at' => gmdate('Y-m-d H:i:s', time() - $keep - 3600),
            'decided_by' => 'admin',
        ]);
        $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'never_reviewed', [
            'status' => 'declared',
            'tracker_id' => $this->tracker(self::PREFIX . 'never_reviewed', false),
            'decided_at' => gmdate('Y-m-d H:i:s', time() - $keep - 86400 * 400),
        ]);

        $pruner = $this->objectManager->get(PrunerInterface::class);
        self::assertInstanceOf(PrunerInterface::class, $pruner);
        $pruner->prune();

        self::assertNotNull(
            $this->rows->row(StorageKind::Cookie, self::PREFIX . 'decided_recently'),
            'The inbox lists who added it for the kept number of days.'
        );
        self::assertNull($this->rows->row(StorageKind::Cookie, self::PREFIX . 'decided_long_ago'));
        self::assertNotNull(
            $this->rows->row(StorageKind::Cookie, self::PREFIX . 'never_reviewed'),
            'An automatic declaration nobody reviewed stays, whatever its age.'
        );
    }

    public function testDeletingATrackerLeavesItsDeclaredRowWithoutATracker(): void
    {
        $trackerId = $this->tracker(self::PREFIX . 'deleted', false);
        $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'deleted', [
            'status' => 'declared',
            'tracker_id' => $trackerId,
        ]);

        $this->trackers()->deleteById($trackerId);

        $row = $this->rows->row(StorageKind::Cookie, self::PREFIX . 'deleted');
        self::assertNotNull($row);
        self::assertNull($row['tracker_id']);
    }

    /**
     * Store a tracker of the pattern, reviewed by a person or declared without one; its id
     *
     * @param string $pattern
     * @param bool $reviewed
     * @return int
     */
    private function tracker(string $pattern, bool $reviewed): int
    {
        $factory = $this->objectManager->get(TrackerFactoryInterface::class);
        self::assertInstanceOf(TrackerFactoryInterface::class, $factory);
        $id = $this->trackers()->save(
            $factory->known($pattern, StorageKind::Cookie, 'statistics', '', '', '', '', false, $reviewed)
        )->getId();
        self::assertNotNull($id);

        return $id;
    }

    private function trackers(): TrackerRepositoryInterface
    {
        $trackers = $this->objectManager->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $trackers);

        return $trackers;
    }
}
