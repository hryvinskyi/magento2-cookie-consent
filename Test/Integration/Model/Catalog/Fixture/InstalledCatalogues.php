<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog\Fixture;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnTrackers;
use Hryvinskyi\CookieConsent\Model\Catalog\PlatformTrackers;
use PHPUnit\Framework\Assert;

/**
 * Whether the database still holds what the installation declared: every entry of the platform's catalogue and the
 * module's own as a tracker of its storage kind and pattern
 *
 * Another test that removed a seeded tracker and did not put it back leaves the database not as installed; a test
 * that depends on the installation says so in one sentence instead of failing somewhere else for that reason.
 */
class InstalledCatalogues
{
    /**
     * @param PlatformTrackers $platform
     * @param OwnTrackers $own
     * @param CatalogTrackerRows $rows
     */
    public function __construct(
        private readonly PlatformTrackers $platform,
        private readonly OwnTrackers $own,
        private readonly CatalogTrackerRows $rows
    ) {
    }

    /**
     * The entries the installation declares, the platform's first
     *
     * @return list<KnownTrackerInterface>
     */
    public function entries(): array
    {
        return array_merge($this->platform->trackers(), $this->own->trackers());
    }

    /**
     * Fail the calling test when an entry of either catalogue is not a tracker, naming every one that is missing
     *
     * @return void
     */
    public function assertInstalled(): void
    {
        $missing = [];
        foreach ($this->entries() as $entry) {
            if ($this->rows->row($entry->getStorageKind()->value, $entry->getPattern()) === null) {
                $missing[] = $entry->getStorageKind()->value . ' ' . $entry->getPattern();
            }
        }

        if ($missing !== []) {
            Assert::fail(
                'The database is not as installed: these entries of the installed catalogues are not trackers: '
                . implode(', ', $missing) . '.'
            );
        }
    }
}
