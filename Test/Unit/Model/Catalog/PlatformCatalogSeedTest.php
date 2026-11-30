<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnStorageNames;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnTrackers;
use Hryvinskyi\CookieConsent\Model\Catalog\PlatformCatalogSeed;
use Hryvinskyi\CookieConsent\Model\Catalog\PlatformTrackers;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\CatalogSeedRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerSourceFake;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNames;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieNameGrammar;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use PHPUnit\Framework\TestCase;

/**
 * The seed hands the platform's entries and then the module's own to the table writer in one call, each storage
 * kind and pattern once, and fails loudly when either of its own catalogues does
 */
class PlatformCatalogSeedTest extends TestCase
{
    public function testItWritesThePlatformsEntriesThenTheModulesOwnInOneCall(): void
    {
        $factory = new KnownTrackerFactoryFake();
        $platform = new PlatformTrackers($factory);
        $own = new OwnTrackers(
            $factory,
            new OwnStorageNames(new ConsentCookieNames(new ScopeConfigFake(), new CookieNameGrammar()))
        );
        $rows = new CatalogSeedRowsFake();

        (new PlatformCatalogSeed($platform, $own, $rows))->apply();

        self::assertCount(1, $rows->calls);
        self::assertSame(
            array_merge($this->keys($platform->trackers()), $this->keys($own->trackers())),
            $this->keys($rows->calls[0])
        );
    }

    public function testAnEntryBothCataloguesKnowIsWrittenOnceAsTheFirstHasIt(): void
    {
        $factory = new KnownTrackerFactoryFake();
        $first = $factory->entry('shared');
        $rows = new CatalogSeedRowsFake();

        (new PlatformCatalogSeed(
            new KnownTrackerSourceFake('platform', [$first, $factory->entry('only_platform')]),
            new KnownTrackerSourceFake('own', [
                $factory->entry('shared'),
                $factory->entry('shared', StorageKind::SessionStorage),
            ]),
            $rows
        ))->apply();

        self::assertSame($first, $rows->calls[0][0]);
        self::assertSame(
            ['cookie shared', 'cookie only_platform', 'session_storage shared'],
            $this->keys($rows->calls[0])
        );
    }

    public function testAFailingCatalogueStopsTheSeedBeforeAnythingIsWritten(): void
    {
        $rows = new CatalogSeedRowsFake();
        $seed = new PlatformCatalogSeed(
            new KnownTrackerSourceFake('platform', [(new KnownTrackerFactoryFake())->entry('a')]),
            new KnownTrackerSourceFake('own', [], new \RuntimeException('broken')),
            $rows
        );

        try {
            $seed->apply();
        } catch (\RuntimeException) {
            self::assertSame([], $rows->calls);

            return;
        }

        self::fail('The failure was swallowed.');
    }

    /**
     * @param list<KnownTrackerInterface> $entries
     * @return list<string>
     */
    private function keys(array $entries): array
    {
        return array_map(
            static fn (KnownTrackerInterface $entry): string => $entry->getStorageKind()->value . ' '
                . $entry->getPattern(),
            $entries
        );
    }
}
