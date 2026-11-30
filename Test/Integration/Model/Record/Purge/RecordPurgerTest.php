<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Purge;

use Hryvinskyi\CookieConsent\Model\Config\RecordSettings;
use Hryvinskyi\CookieConsent\Model\Record\Purge\RecordPurgerInterface;
use Hryvinskyi\CookieConsent\Model\Record\RecordPurger;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Purge\Fixture\PurgeTables;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The purge, resolved through the container, deletes the records older than the retention and the snapshots no
 * remaining record names, and keeps everything else
 *
 * Records and snapshots are written directly with chosen times, under store ids no store uses; every row the test
 * writes or the purge deletes is rolled back with the test's transaction. Before a retention is forced into the
 * configuration table, the stored row is saved; whatever the outcome, the row is put back as it was (or deleted
 * when there was none) and the configuration reloaded, so the configuration and its cache are left as they were.
 */
#[DbIsolation(true)]
class RecordPurgerTest extends TestCase
{
    private const STORE = 64021;
    private const OTHER_STORE = 64022;

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;
    /**
     * @var PurgeTables
     */
    private PurgeTables $tables;
    /**
     * The retention row as it was before the test wrote one; null while the test wrote none
     *
     * @var array{exists: bool, value: string|null}|null
     */
    private ?array $retentionBefore = null;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $tables = $this->objectManager->get(PurgeTables::class);
        self::assertInstanceOf(PurgeTables::class, $tables);
        $this->tables = $tables;
    }

    /**
     * Put the retention row back as it was, whatever happened, and reload the configuration in every path
     *
     * @return void
     */
    protected function tearDown(): void
    {
        $before = $this->retentionBefore;
        if ($before === null) {
            return;
        }
        $this->retentionBefore = null;
        try {
            $this->tables->restoreDefaultConfig(RecordSettings::XML_PATH_RETENTION_DAYS, $before);
        } finally {
            $this->reinitConfig();
        }
    }

    public function testARecordOlderThanTheRetentionGoesAndAYoungerOneStays(): void
    {
        $hash = $this->tables->hash('records');
        $old = $this->tables->insertRecord(self::STORE, 1096, $hash);
        $young = $this->tables->insertRecord(self::STORE, 1094, $hash);

        $this->purger()->purge();

        self::assertFalse($this->tables->hasRecord($old));
        self::assertTrue($this->tables->hasRecord($young));
    }

    public function testARetentionStoredBelowTheFloorPastTheFormKeepsAYoungRecord(): void
    {
        $this->retentionBefore = $this->tables->defaultConfig(RecordSettings::XML_PATH_RETENTION_DAYS);
        $this->writer()->save(RecordSettings::XML_PATH_RETENTION_DAYS, '30');
        $this->reinitConfig();
        $hash = $this->tables->hash('floor');
        $hundredDaysOld = $this->tables->insertRecord(self::STORE, 100, $hash);
        $older = $this->tables->insertRecord(self::STORE, 399, $hash);

        $this->purger()->purge();

        self::assertTrue($this->tables->hasRecord($hundredDaysOld), 'A record of 100 days was purged.');
        self::assertTrue($this->tables->hasRecord($older), 'A record younger than any consent can be was purged.');
    }

    public function testAnOldSnapshotNoRecordNamesGoesAndOneARemainingRecordNamesStays(): void
    {
        $unnamed = $this->tables->insertSnapshot(self::STORE, 1200, $this->tables->hash('unnamed'));
        $named = $this->tables->insertSnapshot(self::STORE, 1200, $this->tables->hash('named'));
        $namedByAPurgedRecord = $this->tables->insertSnapshot(self::STORE, 1200, $this->tables->hash('purged'));
        $newest = $this->tables->insertSnapshot(self::STORE, 1200, $this->tables->hash('newest'));
        $this->tables->insertRecord(self::STORE, 10, $this->tables->hash('named'));
        $purgedRecord = $this->tables->insertRecord(self::STORE, 1200, $this->tables->hash('purged'));

        $this->purger()->purge();

        self::assertFalse($this->tables->hasSnapshot($unnamed), 'An old snapshot no record names stayed.');
        self::assertTrue($this->tables->hasSnapshot($named), 'A snapshot a remaining record names went.');
        self::assertFalse($this->tables->hasRecord($purgedRecord));
        self::assertFalse(
            $this->tables->hasSnapshot($namedByAPurgedRecord),
            'A snapshot whose last record went in the same run stayed.'
        );
        self::assertTrue($this->tables->hasSnapshot($newest), 'The store\'s newest snapshot went.');
    }

    public function testAStoresOnlySnapshotStaysAlthoughItIsOldAndUnnamed(): void
    {
        $only = $this->tables->insertSnapshot(self::OTHER_STORE, 3000, $this->tables->hash('only'));

        $this->purger()->purge();

        self::assertTrue($this->tables->hasSnapshot($only));
    }

    public function testAYoungSnapshotNoRecordNamesStays(): void
    {
        $young = $this->tables->insertSnapshot(self::STORE, 30, $this->tables->hash('young'));
        $this->tables->insertSnapshot(self::STORE, 1, $this->tables->hash('young newest'));

        $this->purger()->purge();

        self::assertTrue($this->tables->hasSnapshot($young));
    }

    private function purger(): RecordPurgerInterface
    {
        $purger = $this->objectManager->get(RecordPurgerInterface::class);
        self::assertInstanceOf(RecordPurger::class, $purger);

        return $purger;
    }

    private function writer(): WriterInterface
    {
        $writer = $this->objectManager->get(WriterInterface::class);
        self::assertInstanceOf(WriterInterface::class, $writer);

        return $writer;
    }

    private function reinitConfig(): void
    {
        $config = $this->objectManager->get(ReinitableConfigInterface::class);
        self::assertInstanceOf(ReinitableConfigInterface::class, $config);
        $config->reinit();
    }
}
