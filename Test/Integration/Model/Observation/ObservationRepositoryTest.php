<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Observations are read through the real container and table; a name is compared byte by byte, and a row only a
 * hand edit could produce reads as absent
 */
#[DbIsolation(true)]
class ObservationRepositoryTest extends TestCase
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

    public function testAStoredRowIsReadByIdAndByName(): void
    {
        $id = $this->rows->insert(StorageKind::IndexedDb, self::PREFIX . 'db', [
            'evidence' => 'server',
            'days_seen' => 3,
            'first_seen_on' => '2026-11-01',
            'last_seen_on' => '2026-11-12',
            'path' => '/cart',
            'initiator' => 'cdn.example.com',
        ]);

        $observation = $this->repository()->getById($id);
        self::assertSame($id, $observation->getId());
        self::assertSame(StorageKind::IndexedDb, $observation->getStorageKind());
        self::assertSame(self::PREFIX . 'db', $observation->getName());
        self::assertSame(ObservationStatus::Waiting, $observation->getStatus());
        self::assertSame(Evidence::Server, $observation->getEvidence());
        self::assertSame(3, $observation->getDaysSeen());
        self::assertSame('2026-11-01', $observation->getFirstSeenOn());
        self::assertSame('2026-11-12', $observation->getLastSeenOn());
        self::assertSame('/cart', $observation->getPath());
        self::assertSame('cdn.example.com', $observation->getInitiator());
        self::assertNull($observation->getTrackerId());
        self::assertFalse($observation->isAutoBarred());

        self::assertSame($id, $this->repository()->find(StorageKind::IndexedDb, self::PREFIX . 'db')?->getId());
        self::assertNull($this->repository()->find(StorageKind::Cookie, self::PREFIX . 'db'));
    }

    public function testNamesThatDifferOnlyInCaseAreTwoObservations(): void
    {
        $lower = $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'case');
        $upper = $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'CASE');

        self::assertNotSame($lower, $upper);
        self::assertSame($lower, $this->repository()->find(StorageKind::Cookie, self::PREFIX . 'case')?->getId());
        self::assertSame($upper, $this->repository()->find(StorageKind::Cookie, self::PREFIX . 'CASE')?->getId());
        self::assertNull($this->repository()->find(StorageKind::Cookie, self::PREFIX . 'Case'));
    }

    public function testAMissingIdIsNoSuchEntity(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->repository()->getById(2147483000);
    }

    public function testARowOnlyAHandEditCouldStoreReadsAsAbsent(): void
    {
        $id = $this->rows->insert(StorageKind::Cookie, self::PREFIX . 'edited', ['status' => 'granted']);

        self::assertNull($this->repository()->find(StorageKind::Cookie, self::PREFIX . 'edited'));
        $this->expectException(NoSuchEntityException::class);
        $this->repository()->getById($id);
    }

    private function repository(): ObservationRepositoryInterface
    {
        $repository = $this->objectManager->get(ObservationRepositoryInterface::class);
        self::assertInstanceOf(ObservationRepositoryInterface::class, $repository);

        return $repository;
    }
}
