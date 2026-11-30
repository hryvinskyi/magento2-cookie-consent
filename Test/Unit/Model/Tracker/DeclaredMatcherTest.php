<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredMatcher;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerPattern;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentCacheFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\DeclaredTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerMatcherFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\DeclaredTrackersFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The declared trackers are read once, kept in the cache, parsed when they come back, and forgotten when a policy
 * change says so
 */
class DeclaredMatcherTest extends TestCase
{
    /**
     * @var DeclaredTrackersFake
     */
    private DeclaredTrackersFake $declared;
    /**
     * @var ConsentCacheFake
     */
    private ConsentCacheFake $cache;

    protected function setUp(): void
    {
        $factory = new DeclaredTrackerFactoryFake();
        $this->declared = new DeclaredTrackersFake([
            $factory->create(new TrackerPattern('_ga*'), StorageKind::Cookie, 'statistics'),
            $factory->create(new TrackerPattern('form_key'), StorageKind::Cookie, 'necessary', true),
        ]);
        $this->cache = new ConsentCacheFake();
    }

    public function testTheTrackersAreReadOnceAndTheNextRequestMatchesFromTheCache(): void
    {
        $first = $this->matcher();
        self::assertSame('statistics', $first->matcher()->match('_ga_X', StorageKind::Cookie)?->getCategoryCode());
        $first->matcher();
        self::assertSame(1, $this->declared->reads);

        $second = $this->matcher()->matcher();
        self::assertSame(1, $this->declared->reads, 'The cached trackers cost no read.');
        $required = $second->match('form_key', StorageKind::Cookie);
        self::assertNotNull($required);
        self::assertTrue($required->isRequired());
        self::assertNull($second->match('_ga_X', StorageKind::LocalStorage));
    }

    public function testForgettingDropsTheMatcherAndCleansTheTag(): void
    {
        $matcher = $this->matcher();
        $matcher->matcher();

        $matcher->forget();

        self::assertSame([[DeclaredMatcher::CACHE_TAG]], $this->cache->cleaned);
        $matcher->matcher();
        self::assertSame(2, $this->declared->reads);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformed(): array
    {
        return [
            'not JSON' => ['nope'],
            'another version' => ['{"v":2,"trackers":[]}'],
            'a key added' => ['{"v":1,"trackers":[],"x":0}'],
            'a pattern outside the grammar' => ['{"v":1,"trackers":[["a b","cookie","statistics",false]]}'],
            'an unknown kind' => ['{"v":1,"trackers":[["_ga","jar","statistics",false]]}'],
            'a code outside the grammar' => ['{"v":1,"trackers":[["_ga","cookie","Stats!",false]]}'],
            'a flag that is no flag' => ['{"v":1,"trackers":[["_ga","cookie","statistics",1]]}'],
            'an entry of three' => ['{"v":1,"trackers":[["_ga","cookie","statistics"]]}'],
        ];
    }

    #[DataProvider('malformed')]
    public function testAMalformedCacheEntryIsIgnoredAndTheTrackersReadAgain(string $document): void
    {
        $this->cache->save(DeclaredMatcher::CACHE_ID, $document, [DeclaredMatcher::CACHE_TAG]);

        $matcher = $this->matcher()->matcher();

        self::assertSame(1, $this->declared->reads);
        self::assertNotNull($matcher->match('_ga_X', StorageKind::Cookie));
    }

    private function matcher(): DeclaredMatcher
    {
        return new DeclaredMatcher(
            $this->declared,
            new TrackerPatternFactoryFake(),
            new DeclaredTrackerFactoryFake(),
            new TrackerMatcherFactoryFake(),
            $this->cache
        );
    }
}
