<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Cache;

use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheStorage;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Cache\Fake\IndexedFrontendFake;
use Magento\Framework\App\Cache\Type\FrontendPool;
use PHPUnit\Framework\TestCase;

/**
 * The module's cache over its real cache type, on a frontend whose tag index can lose an entry: a clean of a tag
 * outdates every entry carrying it, and no other, whether the index still knows the entry or not
 */
class ConsentCacheStorageTest extends TestCase
{
    private const ID = 'hryvinskyi_cookie_consent_declared_list_1';
    private const OTHER_ID = 'hryvinskyi_cookie_consent_policy_2';
    private const TAG = 'hryvinskyi_cookie_consent_1';
    private const OTHER_TAG = 'hryvinskyi_cookie_consent_2';

    /**
     * @var IndexedFrontendFake
     */
    private IndexedFrontendFake $frontend;

    /**
     * @var ConsentCache
     */
    private ConsentCache $type;

    protected function setUp(): void
    {
        $this->frontend = new IndexedFrontendFake();
        $pool = $this->createMock(FrontendPool::class);
        $pool->method('get')->willReturn($this->frontend);
        $this->type = new ConsentCache($pool);
    }

    public function testAnEntryReadsBackAsItWasSavedAndAMissingOneIsNull(): void
    {
        $storage = new ConsentCacheStorage($this->type);
        $storage->save(self::ID, '[["_ga*","cookie","statistics"]]', [self::TAG]);

        self::assertSame('[["_ga*","cookie","statistics"]]', $storage->load(self::ID));
        self::assertSame('[["_ga*","cookie","statistics"]]', $this->fresh()->load(self::ID));
        self::assertNull($storage->load(self::OTHER_ID));
    }

    public function testCleaningATagOutdatesItsEntryEvenWhenTheBackendIndexLostIt(): void
    {
        $this->fresh()->save(self::ID, 'stale list', [self::TAG]);
        $this->frontend->loseFromIndex(self::ID);

        $this->fresh()->cleanTags([self::TAG]);

        self::assertArrayHasKey(self::ID, $this->frontend->entries, 'the backend kept the entry it could not find');
        self::assertNull($this->fresh()->load(self::ID));
    }

    public function testTheBackendIsStillAskedToCleanTheTagsSoWhatItFindsIsFreed(): void
    {
        $this->fresh()->save(self::ID, 'one', [self::TAG]);
        $this->fresh()->save(self::OTHER_ID, 'two', [self::OTHER_TAG]);

        $this->fresh()->cleanTags([self::TAG]);

        self::assertArrayNotHasKey(self::ID, $this->frontend->entries);
        self::assertArrayHasKey(self::OTHER_ID, $this->frontend->entries);
    }

    public function testCleaningATagLeavesTheEntriesOfOtherTagsInForce(): void
    {
        $this->fresh()->save(self::ID, 'one', [self::TAG]);
        $this->fresh()->save(self::OTHER_ID, 'two', [self::OTHER_TAG]);
        $this->frontend->loseFromIndex(self::ID);

        $this->fresh()->cleanTags([self::TAG]);

        self::assertNull($this->fresh()->load(self::ID));
        self::assertSame('two', $this->fresh()->load(self::OTHER_ID));
    }

    public function testAnEntryOfTwoTagsIsOutdatedByACleanOfEither(): void
    {
        $this->fresh()->save(self::ID, 'both', [self::TAG, self::OTHER_TAG]);
        self::assertSame('both', $this->fresh()->load(self::ID));

        $this->fresh()->cleanTags([self::OTHER_TAG]);

        self::assertNull($this->fresh()->load(self::ID));
    }

    public function testARequestThatReadAnEntryBeforeACleanWritesWhatTheNextRequestIgnores(): void
    {
        $this->fresh()->save(self::ID, 'first', [self::TAG]);
        $slow = $this->fresh();
        self::assertSame('first', $slow->load(self::ID));

        $this->fresh()->cleanTags([self::TAG]);
        $slow->save(self::ID, 'built before the change', [self::TAG]);

        self::assertNull($this->fresh()->load(self::ID));
    }

    public function testARequestThatFoundAStampMissingKeepsNothingOnceOneAppeared(): void
    {
        $slow = $this->fresh();
        self::assertNull($slow->load(self::ID));
        $this->fresh()->save(self::OTHER_ID, 'x', [self::TAG]);

        $slow->save(self::ID, 'built before the stamp existed', [self::TAG]);

        self::assertArrayNotHasKey(self::ID, $this->frontend->entries);
    }

    public function testTheCleaningRequestReadsWhatItWritesAfterTheClean(): void
    {
        $storage = $this->fresh();
        $storage->save(self::ID, 'before', [self::TAG]);
        $storage->cleanTags([self::TAG]);
        $storage->save(self::ID, 'after', [self::TAG]);

        self::assertSame('after', $storage->load(self::ID));
        self::assertSame('after', $this->fresh()->load(self::ID));
    }

    public function testNoTagsCleansNothing(): void
    {
        $this->fresh()->save(self::ID, 'kept', [self::TAG]);

        $this->fresh()->cleanTags([]);

        self::assertSame('kept', $this->fresh()->load(self::ID));
    }

    public function testAnEntryWrittenWithoutAGenerationOrUnderNoneIsAMiss(): void
    {
        $this->frontend->entries[self::ID] = '[["_ga*","cookie","statistics"]]';
        self::assertNull($this->fresh()->load(self::ID));

        $this->fresh()->save(self::ID, 'kept', [self::TAG]);
        $this->frontend->entries[ConsentCache::GENERATION_ID] = 'not a stamp';
        self::assertNull($this->fresh()->load(self::ID));
        $this->frontend->entries[self::ID] = "{}\nkept";
        self::assertNull($this->fresh()->load(self::ID));
    }

    public function testCleaningTheWholeTypeOutdatesEveryEntryEvenWhenTheIndexLostThem(): void
    {
        $this->fresh()->save(self::ID, 'one', [self::TAG]);
        $this->fresh()->save(self::OTHER_ID, 'two', [self::OTHER_TAG]);
        $this->frontend->loseFromIndex(self::ID);
        $this->frontend->loseFromIndex(self::OTHER_ID);

        self::assertTrue($this->type->clean());

        self::assertArrayNotHasKey(ConsentCache::GENERATION_ID, $this->frontend->entries);
        self::assertNull($this->fresh()->load(self::ID));
        self::assertNull($this->fresh()->load(self::OTHER_ID));
    }

    public function testAResetForgetsTheStampsSoACleanByAnotherRequestIsSeen(): void
    {
        $storage = $this->fresh();
        $storage->save(self::ID, 'one', [self::TAG]);
        self::assertSame('one', $storage->load(self::ID));

        $this->frontend->loseFromIndex(self::ID);
        $this->fresh()->cleanTags([self::TAG]);
        self::assertSame('one', $storage->load(self::ID), 'within a request a stamp is read once');

        $storage->_resetState();
        self::assertNull($storage->load(self::ID));
    }

    /**
     * A storage as a new request builds it
     *
     * @return ConsentCacheStorage
     */
    private function fresh(): ConsentCacheStorage
    {
        return new ConsentCacheStorage($this->type);
    }
}
