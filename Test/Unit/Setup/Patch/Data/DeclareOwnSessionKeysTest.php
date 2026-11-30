<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Setup\Patch\Data;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnStorageNames;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnTrackers;
use Hryvinskyi\CookieConsent\Model\Catalog\PlatformCatalogSeed;
use Hryvinskyi\CookieConsent\Model\Catalog\PlatformTrackers;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNames;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieNameGrammar;
use Hryvinskyi\CookieConsent\Setup\Patch\Data\DeclareOwnSessionKeys;
use Hryvinskyi\CookieConsent\Setup\Patch\Data\SeedPlatformTrackers;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\CatalogSeedRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake\KnownTrackerFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * The patch runs the seed once more after the first one, so an installation gains the module's newer own keys
 */
class DeclareOwnSessionKeysTest extends TestCase
{
    public function testItHandsTheSeedEveryOwnKeyAfterTheFirstSeed(): void
    {
        $factory = new KnownTrackerFactoryFake();
        $rows = new CatalogSeedRowsFake();
        $own = new OwnTrackers(
            $factory,
            new OwnStorageNames(new ConsentCookieNames(new ScopeConfigFake(), new CookieNameGrammar()))
        );
        $patch = new DeclareOwnSessionKeys(new PlatformCatalogSeed(new PlatformTrackers($factory), $own, $rows));

        self::assertSame($patch, $patch->apply());
        self::assertSame([SeedPlatformTrackers::class], DeclareOwnSessionKeys::getDependencies());
        self::assertSame([], $patch->getAliases());
        self::assertCount(1, $rows->calls);
        $seeded = array_map(
            static fn (KnownTrackerInterface $entry): string => $entry->getStorageKind()->value . ' '
                . $entry->getPattern(),
            $rows->calls[0] ?? []
        );
        self::assertContains('session_storage hryvinskyi_cookie_consent_rule_hits', $seeded);
        self::assertContains('session_storage hryvinskyi_cookie_consent_visit', $seeded);
        self::assertContains('session_storage hryvinskyi-cc-withdrawn', $seeded);
    }
}
