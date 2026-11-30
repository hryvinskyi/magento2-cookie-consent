<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Cache\PolicyCacheTag;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Runtime\DeclaredList;
use Hryvinskyi\CookieConsent\Model\Runtime\Optional\DeclaredListDocument;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentCacheFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\DeclaredTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional\Fake\DeclaredTrackersFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * The declared list: the trackers a script can see, essential ones and unknown categories included, in the shape
 * the browser parses; cached per store under the store's tag, parsed when it comes back, rebuilt when what comes
 * back is not a list, and a warning when every page would carry more than 500 entries
 */
class DeclaredListTest extends TestCase
{
    private const STORE = 3;
    private const CACHE_ID = 'hryvinskyi_cookie_consent_declared_list_3';

    /**
     * @var ConsentCacheFake
     */
    private ConsentCacheFake $cache;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->cache = new ConsentCacheFake();
        $this->logger = new LoggerFake();
    }

    public function testTheListBuiltFromTheFixturesTrackersIsTheFixturesSlice(): void
    {
        $pattern = $this->fixture();
        $trackers = [];
        foreach (Vectors::records($pattern, 'trackers') as $tracker) {
            $trackers[] = $this->tracker(
                Vectors::string($tracker, 'pattern'),
                StorageKind::from(Vectors::string($tracker, 'kind')),
                Vectors::string($tracker, 'category'),
                Vectors::bool($tracker, 'required')
            );
        }

        $list = $this->list(new DeclaredTrackersFake($trackers))->forStore(self::STORE);

        self::assertSame($this->fixtureSlice(), $list);
    }

    public function testKindsAScriptCannotSeeAreLeftOutAndEssentialAndUnknownCategoriesStay(): void
    {
        $list = $this->list(new DeclaredTrackersFake([
            $this->tracker('offline_catalog', StorageKind::IndexedDb, 'preferences'),
            $this->tracker('form_key', StorageKind::Cookie, 'necessary', true),
            $this->tracker('ads_beacon', StorageKind::Pixel, 'marketing'),
            $this->tracker('legacy_*', StorageKind::Cookie, 'retired'),
            $this->tracker('ab_test', StorageKind::SessionStorage, 'statistics'),
        ]))->forStore(self::STORE);

        self::assertSame(
            [
                ['form_key', 'cookie', 'necessary'],
                ['legacy_*', 'cookie', 'retired'],
                ['ab_test', 'session_storage', 'statistics'],
            ],
            $list
        );
    }

    public function testTheListIsCachedUnderTheStoresTagAndReadBackWithoutAQuery(): void
    {
        $trackers = new DeclaredTrackersFake([$this->tracker('stats_*', StorageKind::Cookie, 'statistics')]);
        $built = $this->list($trackers)->forStore(self::STORE);

        self::assertSame(['hryvinskyi_cookie_consent_3'], $this->cache->entries[self::CACHE_ID]['tags'] ?? null);
        self::assertSame(
            '{"v":1,"trackers":[["stats_*","cookie","statistics"]]}',
            $this->cache->entries[self::CACHE_ID]['data'] ?? null
        );

        $warm = new DeclaredTrackersFake([]);
        self::assertSame($built, $this->list($warm)->forStore(self::STORE));
        self::assertSame(0, $warm->reads);
    }

    public function testEachStoreHasItsOwnEntry(): void
    {
        $list = $this->list(new DeclaredTrackersFake([$this->tracker('form_key', StorageKind::Cookie, 'necessary')]));
        $list->forStore(1);
        $list->forStore(2);

        self::assertSame(
            ['hryvinskyi_cookie_consent_declared_list_1', 'hryvinskyi_cookie_consent_declared_list_2'],
            array_keys($this->cache->entries)
        );
        self::assertSame(
            ['hryvinskyi_cookie_consent_2'],
            $this->cache->entries['hryvinskyi_cookie_consent_declared_list_2']['tags'] ?? null
        );
    }

    public function testTheListIsKeptForTheRequestUntilItIsToldToForget(): void
    {
        $trackers = new DeclaredTrackersFake([$this->tracker('form_key', StorageKind::Cookie, 'necessary')]);
        $list = $this->list($trackers);
        $list->forStore(self::STORE);
        $list->forStore(self::STORE);

        self::assertSame(1, $this->cache->loads);
        self::assertSame(1, $trackers->reads);

        $list->forget();
        $this->cache->cleanTags(['hryvinskyi_cookie_consent_3']);
        $trackers->trackers = [$this->tracker('stats_*', StorageKind::Cookie, 'statistics')];

        self::assertSame([['stats_*', 'cookie', 'statistics']], $list->forStore(self::STORE));
        self::assertSame(2, $trackers->reads);
    }

    public function testResettingAfterARequestForgets(): void
    {
        $trackers = new DeclaredTrackersFake([]);
        $list = $this->list($trackers);
        $list->forStore(self::STORE);
        $list->_resetState();
        $list->forStore(self::STORE);

        self::assertSame(2, $this->cache->loads);
    }

    #[DataProvider('malformedEntries')]
    public function testAMalformedCachedEntryIsIgnoredAndTheListRebuilt(string $document): void
    {
        $this->cache->save(self::CACHE_ID, $document, ['hryvinskyi_cookie_consent_3']);
        $trackers = new DeclaredTrackersFake([$this->tracker('form_key', StorageKind::Cookie, 'necessary')]);

        $list = $this->list($trackers)->forStore(self::STORE);

        self::assertSame([['form_key', 'cookie', 'necessary']], $list);
        self::assertSame(1, $trackers->reads);
        self::assertSame(
            '{"v":1,"trackers":[["form_key","cookie","necessary"]]}',
            $this->cache->entries[self::CACHE_ID]['data'] ?? null
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformedEntries(): array
    {
        return [
            'not JSON' => ['{"v":1,"trackers":'],
            'a list' => ['[1,[]]'],
            'another version' => ['{"v":2,"trackers":[]}'],
            'the version as text' => ['{"v":"1","trackers":[]}'],
            'no trackers' => ['{"v":1}'],
            'a key added' => ['{"v":1,"trackers":[],"more":true}'],
            'trackers as an object' => ['{"v":1,"trackers":{"a":["form_key","cookie","necessary"]}}'],
            'an entry of two' => ['{"v":1,"trackers":[["form_key","cookie"]]}'],
            'an entry of four' => ['{"v":1,"trackers":[["form_key","cookie","necessary",true]]}'],
            'an entry as an object' => [
                '{"v":1,"trackers":[{"pattern":"form_key","kind":"cookie","category":"necessary"}]}',
            ],
            'a number for a pattern' => ['{"v":1,"trackers":[[7,"cookie","necessary"]]}'],
            'a kind no script sees' => ['{"v":1,"trackers":[["db","indexed_db","necessary"]]}'],
            'an unknown kind' => ['{"v":1,"trackers":[["x","flash","necessary"]]}'],
            'a pattern the grammar refuses' => ['{"v":1,"trackers":[["a**b","cookie","necessary"]]}'],
            'a category code the grammar refuses' => ['{"v":1,"trackers":[["x","cookie","Not A Code"]]}'],
            'too deep' => ['{"v":1,"trackers":[[["form_key"],"cookie","necessary"]]}'],
        ];
    }

    public function testAnEmptyCachedListIsAList(): void
    {
        $this->cache->save(self::CACHE_ID, '{"v":1,"trackers":[]}', ['hryvinskyi_cookie_consent_3']);
        $trackers = new DeclaredTrackersFake([$this->tracker('form_key', StorageKind::Cookie, 'necessary')]);

        self::assertSame([], $this->list($trackers)->forStore(self::STORE));
        self::assertSame(0, $trackers->reads);
    }

    public function testATrackerReadThatFailsIsThrownAndNothingIsCached(): void
    {
        $list = $this->list(new DeclaredTrackersFake([], new \RuntimeException('The tracker table cannot be read.')));

        try {
            $list->forStore(self::STORE);
            self::fail('A failed tracker read was answered.');
        } catch (\RuntimeException) {
            self::assertSame([], $this->cache->entries);
        }
    }

    public function testMoreThanFiveHundredEntriesAreLoggedOnceWhenTheListIsBuilt(): void
    {
        $trackers = [];
        for ($index = 0; $index < 501; $index++) {
            $trackers[] = $this->tracker('imported_' . $index, StorageKind::Cookie, 'marketing');
        }
        $trackers[] = $this->tracker('imported_db', StorageKind::IndexedDb, 'marketing');
        $list = $this->list(new DeclaredTrackersFake($trackers));

        self::assertCount(501, $list->forStore(self::STORE));
        $list->forStore(self::STORE);
        $list->forget();
        $list->forStore(self::STORE);

        self::assertCount(1, $this->logger->records);
        self::assertSame(LogLevel::WARNING, $this->logger->records[0]['level']);
        self::assertSame(
            'The declared trackers of store 3 list 501 cookies and storage keys, more than 500; every storefront ' .
            'page carries all of them.',
            $this->logger->records[0]['message']
        );
    }

    public function testFiveHundredEntriesAreNotLogged(): void
    {
        $trackers = [];
        for ($index = 0; $index < 500; $index++) {
            $trackers[] = $this->tracker('imported_' . $index, StorageKind::LocalStorage, 'marketing');
        }
        $trackers[] = $this->tracker('imported_pixel', StorageKind::Pixel, 'marketing');

        self::assertCount(500, $this->list(new DeclaredTrackersFake($trackers))->forStore(self::STORE));
        self::assertSame([], $this->logger->records);
    }

    /**
     * The declared list over the given stored trackers and this test's cache and logger
     *
     * @param DeclaredTrackersFake $trackers
     * @return DeclaredList
     */
    private function list(DeclaredTrackersFake $trackers): DeclaredList
    {
        return new DeclaredList(
            $trackers,
            new DeclaredListDocument(new TrackerPatternFactoryFake(), new CategoryCodeGrammar()),
            $this->cache,
            new PolicyCacheTag(),
            $this->logger
        );
    }

    /**
     * @param string $pattern
     * @param StorageKind $kind
     * @param string $category
     * @param bool $required
     * @return DeclaredTrackerInterface
     */
    private function tracker(
        string $pattern,
        StorageKind $kind,
        string $category,
        bool $required = false
    ): DeclaredTrackerInterface {
        return (new DeclaredTrackerFactoryFake())->create(
            (new TrackerPatternFactoryFake())->create($pattern),
            $kind,
            $category,
            $required
        );
    }

    /**
     * The shared slice fixture's pattern entry
     *
     * @return array<mixed>
     */
    private function fixture(): array
    {
        return Vectors::map(Vectors::load('slices')['pattern'] ?? null, 'pattern');
    }

    /**
     * The slice of the shared fixture's pattern entry, checked to be a list of string triples
     *
     * @return list<array{string, string, string}>
     */
    private function fixtureSlice(): array
    {
        $slice = [];
        foreach (Vectors::map($this->fixture()['slice'] ?? null, 'pattern.slice') as $index => $entry) {
            $entry = Vectors::map($entry, 'pattern.slice[' . $index . ']');
            self::assertCount(3, $entry);
            $slice[] = [Vectors::string($entry, '0'), Vectors::string($entry, '1'), Vectors::string($entry, '2')];
        }

        return $slice;
    }
}
