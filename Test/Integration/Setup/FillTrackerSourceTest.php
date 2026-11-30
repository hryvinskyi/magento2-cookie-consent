<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Setup;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Observation;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker as TrackerResource;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker;
use Hryvinskyi\CookieConsent\Setup\Patch\Data\FillTrackerSource;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Trackers stored before the source was recorded get the source their origin and observations tell; a tracker
 * that already has another source keeps it
 */
#[DbIsolation(true)]
class FillTrackerSourceTest extends TestCase
{
    private const PREFIX = '_cc_fill_source_';

    public function testEachSeededRowGetsTheSourceOfItsOriginAndObservations(): void
    {
        $catalog = $this->insert('catalog', TrackerInterface::ORIGIN_CATALOG);
        $advisor = $this->insert('advisor', 'model_advisor');
        $declared = $this->insert('declared', TrackerInterface::ORIGIN_MANUAL);
        $hand = $this->insert('hand', TrackerInterface::ORIGIN_MANUAL);
        $kept = $this->insert('kept', TrackerInterface::ORIGIN_MANUAL, TrackerInterface::SOURCE_OBSERVED);
        $observations = Bootstrap::getObjectManager()->get(ObservationTableRows::class);
        self::assertInstanceOf(ObservationTableRows::class, $observations);
        $observations->insert(
            StorageKind::Cookie,
            ObservationTableRows::PREFIX . 'declared',
            [Observation::TRACKER_ID => $declared, Observation::STATUS => 'declared']
        );

        $this->patch()->apply();

        self::assertSame(TrackerInterface::SOURCE_KNOWN, $this->sourceOf($catalog));
        self::assertSame(TrackerInterface::SOURCE_OBSERVED, $this->sourceOf($advisor));
        self::assertSame(TrackerInterface::SOURCE_OBSERVED, $this->sourceOf($declared));
        self::assertSame(TrackerInterface::SOURCE_HAND, $this->sourceOf($hand));
        self::assertSame(TrackerInterface::SOURCE_OBSERVED, $this->sourceOf($kept));
    }

    public function testApplyingThePatchAgainChangesNothing(): void
    {
        $this->insert('again', TrackerInterface::ORIGIN_CATALOG);
        $this->patch()->apply();
        $before = $this->connection()->fetchPairs(
            $this->connection()->select()->from($this->table(), [Tracker::ID, Tracker::SOURCE])
        );

        $this->patch()->apply();

        self::assertSame(
            $before,
            $this->connection()->fetchPairs(
                $this->connection()->select()->from($this->table(), [Tracker::ID, Tracker::SOURCE])
            )
        );
    }

    private function insert(string $name, string $origin, ?string $source = null): int
    {
        $row = [
            Tracker::PATTERN => self::PREFIX . $name,
            Tracker::STORAGE_KIND => StorageKind::Cookie->value,
            Tracker::CATEGORY_CODE => 'statistics',
            Tracker::ORIGIN => $origin,
            Tracker::CONFIDENCE => $origin === 'model_advisor' ? 0.5 : null,
        ];
        if ($source !== null) {
            $row[Tracker::SOURCE] = $source;
        }
        $this->connection()->insert($this->table(), $row);
        $id = $this->connection()->fetchOne(
            $this->connection()->select()
                ->from($this->table(), [Tracker::ID])
                ->where(Tracker::PATTERN . ' = ?', self::PREFIX . $name)
        );
        self::assertIsNumeric($id);

        return (int) $id;
    }

    private function sourceOf(int $trackerId): string
    {
        $source = $this->connection()->fetchOne(
            $this->connection()->select()
                ->from($this->table(), [Tracker::SOURCE])
                ->where(Tracker::ID . ' = ?', $trackerId)
        );
        self::assertNotSame('', $source, 'The tracker has a source.');

        return $source;
    }

    private function patch(): FillTrackerSource
    {
        $patch = Bootstrap::getObjectManager()->create(FillTrackerSource::class);
        self::assertInstanceOf(FillTrackerSource::class, $patch);

        return $patch;
    }

    private function table(): string
    {
        return $this->resource()->getTableName(TrackerResource::TABLE);
    }

    private function connection(): AdapterInterface
    {
        return $this->resource()->getConnection();
    }

    private function resource(): ResourceConnection
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);

        return $resource;
    }
}
