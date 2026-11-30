<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Observation\KnownNames;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentCacheFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ObservationTableFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The known names are read once per kind, kept in the cache, parsed when they come back, and forgotten on demand
 */
class KnownNamesTest extends TestCase
{
    /**
     * @var ObservationTableFake
     */
    private ObservationTableFake $table;
    /**
     * @var ConsentCacheFake
     */
    private ConsentCacheFake $cache;

    protected function setUp(): void
    {
        $this->table = new ObservationTableFake();
        $this->cache = new ConsentCacheFake();
        $this->table->seed(StorageKind::Cookie, '_ga', ['last_seen_on' => '2026-11-12']);
        $this->table->seed(StorageKind::Cookie, '42', [
            'evidence' => Evidence::Server->value,
            'status' => ObservationStatus::Ignored->value,
        ]);
        $this->table->seed(StorageKind::LocalStorage, 'key');
    }

    public function testAKindIsReadOnceThenTheNextRequestReadsTheCache(): void
    {
        $first = new KnownNames($this->table, $this->cache);
        self::assertSame(
            ['day' => '2026-11-12', 'evidence' => Evidence::Browser, 'status' => ObservationStatus::Waiting],
            $first->get(StorageKind::Cookie, '_ga')
        );
        self::assertNull($first->get(StorageKind::Cookie, 'key'), 'Each kind holds only its own names.');
        self::assertSame(1, $this->table->queries);
        $first->store();
        self::assertSame(1, $this->cache->saves);

        $second = new KnownNames($this->table, $this->cache);
        self::assertSame(
            ['day' => '2026-11-01', 'evidence' => Evidence::Server, 'status' => ObservationStatus::Ignored],
            $second->get(StorageKind::Cookie, '42')
        );
        self::assertSame(1, $this->table->queries, 'The cached kind costs no query.');
        $second->store();
        self::assertSame(1, $this->cache->saves, 'Nothing noted, nothing kept.');
    }

    public function testWhatIsNotedIsKeptForTheNextRequest(): void
    {
        $known = new KnownNames($this->table, $this->cache);
        $known->put(StorageKind::Cookie, '_new', '2026-11-13', Evidence::Server, ObservationStatus::Waiting);
        $known->remove(StorageKind::Cookie, '_ga');
        $known->store();

        $next = new KnownNames($this->table, $this->cache);
        self::assertSame('2026-11-13', $next->get(StorageKind::Cookie, '_new')['day'] ?? null);
        self::assertNull($next->get(StorageKind::Cookie, '_ga'));
        self::assertSame(1, $this->table->queries);
    }

    public function testForgettingDropsWhatIsInMemoryAndCleansTheTag(): void
    {
        $known = new KnownNames($this->table, $this->cache);
        $known->get(StorageKind::Cookie, '_ga');
        $known->store();

        $known->forget();

        self::assertSame([[KnownNames::CACHE_TAG]], $this->cache->cleaned);
        self::assertSame([], $this->cache->entries);
        $known->get(StorageKind::Cookie, '_ga');
        self::assertSame(2, $this->table->queries);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformed(): array
    {
        return [
            'not JSON' => ['{'],
            'a list' => ['[]'],
            'another version' => ['{"v":2,"kind":"cookie","names":[]}'],
            'another kind' => ['{"v":1,"kind":"local_storage","names":[]}'],
            'a key added' => ['{"v":1,"kind":"cookie","names":[],"x":1}'],
            'names an object' => ['{"v":1,"kind":"cookie","names":{"_ga":["2026-11-12","browser","waiting"]}}'],
            'an entry of three' => ['{"v":1,"kind":"cookie","names":[["_ga","2026-11-12","browser"]]}'],
            'a number for a name' => ['{"v":1,"kind":"cookie","names":[[42,"2026-11-12","browser","waiting"]]}'],
            'an empty name' => ['{"v":1,"kind":"cookie","names":[["","2026-11-12","browser","waiting"]]}'],
            'a day not spelled as one' => [
                '{"v":1,"kind":"cookie","names":[["_ga","13.11.2026","browser","waiting"]]}',
            ],
            'an unknown evidence' => ['{"v":1,"kind":"cookie","names":[["_ga","2026-11-12","admin","waiting"]]}'],
            'an unknown status' => ['{"v":1,"kind":"cookie","names":[["_ga","2026-11-12","browser","granted"]]}'],
            'too deep' => ['{"v":1,"kind":"cookie","names":[["_ga","2026-11-12","browser",["waiting"]]]}'],
        ];
    }

    #[DataProvider('malformed')]
    public function testAMalformedCacheEntryIsIgnoredAndTheKindReadAgain(string $document): void
    {
        $this->cache->save(KnownNames::CACHE_ID_PREFIX . 'cookie', $document, [KnownNames::CACHE_TAG]);

        $known = new KnownNames($this->table, $this->cache);

        self::assertSame('2026-11-12', $known->get(StorageKind::Cookie, '_ga')['day'] ?? null);
        self::assertSame(1, $this->table->queries);
    }

    public function testARowOnlyAHandEditCouldStoreIsLeftOut(): void
    {
        $this->table->seed(StorageKind::Cookie, '_edited', ['status' => 'granted']);

        $known = new KnownNames($this->table, $this->cache);

        self::assertNull($known->get(StorageKind::Cookie, '_edited'));
        self::assertNotNull($known->get(StorageKind::Cookie, '_ga'));
    }
}
