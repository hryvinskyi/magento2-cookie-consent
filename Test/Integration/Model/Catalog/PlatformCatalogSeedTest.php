<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\KnownTrackersInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\PlatformCatalogSeed;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog\Fixture\CatalogTrackerRows;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog\Fixture\InstalledCatalogues;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The installation holds the platform's catalogue and the module's own storage as reviewed catalogue trackers,
 * worded by their phrases and without text; declaring them again changes nothing, and leaves what a merchant made
 * of a tracker as it is
 */
#[DbIsolation(true)]
class PlatformCatalogSeedTest extends TestCase
{
    protected function setUp(): void
    {
        $this->get(InstalledCatalogues::class)->assertInstalled();
    }

    public function testEveryEntryOfBothCataloguesIsInstalledAsAReviewedCatalogueTracker(): void
    {
        $rows = $this->get(CatalogTrackerRows::class);

        foreach ($this->seededEntries() as $entry) {
            $key = $entry->getStorageKind()->value . ' ' . $entry->getPattern();
            $row = $rows->row($entry->getStorageKind()->value, $entry->getPattern());
            self::assertNotNull($row, $key . ' is installed.');
            self::assertSame(TrackerInterface::ORIGIN_CATALOG, $row['origin'], $key);
            self::assertSame('1', (string) $this->scalar($row['is_reviewed']), $key);
            self::assertSame($entry->isRequired() ? '1' : '0', (string) $this->scalar($row['is_required']), $key);
            self::assertSame($entry->getCategoryCode(), $row['category_code'], $key);
            self::assertSame($entry->getProvider(), $row['provider'], $key);
            self::assertSame($entry->getProviderUrl(), $row['provider_url'], $key);
            self::assertSame($entry->getPurposePhrase(), $row['purpose_phrase'], $key);
            self::assertSame($entry->getRetentionPhrase(), $row['retention_phrase'], $key);
            self::assertNull($row['confidence'], $key);
            self::assertSame(0, $rows->texts((int) $this->scalar($row['tracker_id'])), $key . ' has no text.');
        }
    }

    public function testNothingOfEitherCatalogueIsLeftToAdd(): void
    {
        $seeded = [];
        foreach ($this->seededEntries() as $entry) {
            $seeded[$entry->getStorageKind()->value . ' ' . $entry->getPattern()] = true;
        }

        foreach ($this->get(KnownTrackersInterface::class)->undeclared() as $entry) {
            self::assertArrayNotHasKey($entry->getStorageKind()->value . ' ' . $entry->getPattern(), $seeded);
        }
    }

    public function testDeclaringTheCataloguesAgainChangesNothing(): void
    {
        $rows = $this->get(CatalogTrackerRows::class);
        $before = $rows->all();

        $this->get(PlatformCatalogSeed::class)->apply();

        self::assertSame($before, $rows->all());
    }

    public function testDeclaringAgainLeavesWhatAMerchantMadeOfATrackerAndRestoresOnlyWhatIsMissing(): void
    {
        $repository = $this->get(TrackerRepositoryInterface::class);
        $persistent = $repository->find(StorageKind::Cookie, 'persistent_shopping_cart');
        self::assertNotNull($persistent);
        $repository->save($persistent->setCategoryCode('preferences')->setProvider('Shop'));
        $friend = $repository->find(StorageKind::Cookie, 'stf');
        self::assertNotNull($friend);
        $friendId = $friend->getId();
        self::assertNotNull($friendId);
        $repository->deleteById($friendId);

        $this->get(PlatformCatalogSeed::class)->apply();

        $rows = $this->get(CatalogTrackerRows::class);
        $kept = $rows->row('cookie', 'persistent_shopping_cart');
        self::assertNotNull($kept);
        self::assertSame('preferences', $kept['category_code']);
        self::assertSame('Shop', $kept['provider']);
        $restored = $rows->row('cookie', 'stf');
        self::assertNotNull($restored);
        self::assertSame('necessary', $restored['category_code']);
        self::assertSame(TrackerInterface::ORIGIN_CATALOG, $restored['origin']);
    }

    /**
     * The entries of the two catalogues the installation declares
     *
     * @return list<KnownTrackerInterface>
     */
    private function seededEntries(): array
    {
        $entries = $this->get(InstalledCatalogues::class)->entries();
        self::assertNotEmpty($entries);

        return $entries;
    }

    /**
     * A column's value as the scalar the database returned
     *
     * @param mixed $value
     * @return int|string
     */
    private function scalar(mixed $value): int|string
    {
        self::assertTrue(is_int($value) || is_string($value));

        return $value;
    }

    /**
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $instance = Bootstrap::getObjectManager()->get($type);
        self::assertInstanceOf($type, $instance);

        return $instance;
    }
}
