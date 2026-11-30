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
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamp;
use Hryvinskyi\CookieConsent\Model\Observation\StatusRowsInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Observation;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The transition that takes a declared observation back to waiting, on the real observation and tracker tables
 *
 * Nothing here commits, so the isolating transaction rolls every row back; the announced policy change is flushed
 * so none is left pending for the next test.
 */
#[DbIsolation(true)]
class ReopeningTest extends TestCase
{
    private const PREFIX = ObservationTableRows::PREFIX . 'reopen_';

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var ObservationTableRows
     */
    private ObservationTableRows $table;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $table = $this->objectManager->get(ObservationTableRows::class);
        self::assertInstanceOf(ObservationTableRows::class, $table);
        $this->table = $table;
    }

    protected function tearDown(): void
    {
        $change = $this->objectManager->get(PolicyChangeInterface::class);
        self::assertInstanceOf(PolicyChangeInterface::class, $change);
        $change->flush();
    }

    public function testAnObservationDeclaredAsATrackerNobodyReviewedIsFoundAndReopenedBarredWithoutTheLink(): void
    {
        $trackerId = $this->tracker('declared', false);
        $id = $this->declared('declared', $trackerId);
        $rows = $this->rows();

        self::assertSame($id, $rows->lockDeclaredAs($trackerId));
        self::assertTrue($rows->markReopened($id, $trackerId));

        $row = $this->table->row(StorageKind::Cookie, self::PREFIX . 'declared');
        self::assertNotNull($row);
        self::assertSame('waiting', $row[Observation::STATUS]);
        self::assertNull($row[Observation::TRACKER_ID]);
        self::assertSame(1, $this->intOf($row[Observation::IS_AUTO_BARRED]));
        self::assertFalse($rows->markReopened($id, $trackerId), 'A reopened row is reopened once.');
        self::assertNull($rows->lockDeclaredAs($trackerId), 'Nothing names the tracker any more.');
    }

    public function testATrackerAPersonReviewedHasNoObservationToReopen(): void
    {
        $trackerId = $this->tracker('reviewed', true);
        $this->declared('reviewed', $trackerId);

        self::assertNull($this->rows()->lockDeclaredAs($trackerId));
    }

    public function testAnObservationDeclaredAsAnotherTrackerIsLeftAsItIs(): void
    {
        $trackerId = $this->tracker('own', false);
        $otherId = $this->tracker('other', false);
        $id = $this->declared('own', $trackerId);

        self::assertFalse($this->rows()->markReopened($id, $otherId));

        $row = $this->table->row(StorageKind::Cookie, self::PREFIX . 'own');
        self::assertNotNull($row);
        self::assertSame('declared', $row[Observation::STATUS]);
        self::assertSame($trackerId, $this->intOf($row[Observation::TRACKER_ID]));
        self::assertSame(0, $this->intOf($row[Observation::IS_AUTO_BARRED]));
    }

    public function testAWaitingObservationIsNeitherFoundNorReopenedAndOnlyAWaitingOneIsDeclared(): void
    {
        $trackerId = $this->tracker('waiting', false);
        $id = $this->table->insert(StorageKind::Cookie, self::PREFIX . 'waiting');
        $rows = $this->rows();

        self::assertNull($rows->lockDeclaredAs($trackerId));
        self::assertFalse($rows->markReopened($id, $trackerId));
        $stamp = new DecisionStamp('', 1794528000);
        self::assertTrue($rows->markDeclared($id, $trackerId, $stamp));
        self::assertFalse($rows->markDeclared($id, $trackerId, $stamp), 'A declared row is not declared again.');
    }

    /**
     * Store an unreviewed or reviewed proposal for the name with the test prefix; its id
     *
     * @param string $suffix
     * @param bool $reviewed
     * @return int
     */
    private function tracker(string $suffix, bool $reviewed): int
    {
        $factory = $this->objectManager->get(TrackerFactoryInterface::class);
        self::assertInstanceOf(TrackerFactoryInterface::class, $factory);
        $trackers = $this->objectManager->get(TrackerRepositoryInterface::class);
        self::assertInstanceOf(TrackerRepositoryInterface::class, $trackers);
        $tracker = $trackers->save(
            $factory->proposed(
                self::PREFIX . $suffix,
                StorageKind::Cookie,
                'statistics',
                'Reopening Co',
                '',
                '',
                '',
                'test_proposer',
                0.9,
                $reviewed
            )
        );
        $id = $tracker->getId();
        self::assertNotNull($id);

        return $id;
    }

    /**
     * Store an observation of the name with the test prefix, declared as the tracker; its id
     *
     * @param string $suffix
     * @param int $trackerId
     * @return int
     */
    private function declared(string $suffix, int $trackerId): int
    {
        return $this->table->insert(
            StorageKind::Cookie,
            self::PREFIX . $suffix,
            [Observation::STATUS => 'declared', Observation::TRACKER_ID => $trackerId]
        );
    }

    /**
     * A column the database returned as a number, as an int
     *
     * @param mixed $value
     * @return int
     */
    private function intOf(mixed $value): int
    {
        self::assertIsNumeric($value);

        return (int) $value;
    }

    /**
     * @return StatusRowsInterface
     */
    private function rows(): StatusRowsInterface
    {
        $rows = $this->objectManager->get(StatusRowsInterface::class);
        self::assertInstanceOf(StatusRowsInterface::class, $rows);

        return $rows;
    }
}
