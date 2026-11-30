<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Model\Cache\PolicyCacheTag;
use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationDocument;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreDeclaration;
use Hryvinskyi\CookieConsent\Model\Declaration\TrackerFields;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentCacheFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationBuilderFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake\DeclarationTrackerFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * The published reader answers from memory, then from the module's cache, then from the builder, keeping what it
 * built under the store's tag; a cached entry that does not read back is ignored and a failed build is not cached
 */
class StoreDeclarationTest extends TestCase
{
    private const STORE = 3;

    /**
     * @var ConsentCacheFake
     */
    private ConsentCacheFake $cache;

    /**
     * @var DeclarationBuilderFake
     */
    private DeclarationBuilderFake $builder;

    protected function setUp(): void
    {
        $this->cache = new ConsentCacheFake();
        $this->builder = new DeclarationBuilderFake($this->declaration('Statistics'));
    }

    public function testAColdReadBuildsAndCachesUnderTheStoresTag(): void
    {
        $read = $this->reader()->forStore(self::STORE);

        self::assertSame($this->builder->declaration, $read);
        self::assertSame([self::STORE], $this->builder->builds);
        self::assertSame(
            ['hryvinskyi_cookie_consent_' . self::STORE],
            $this->cache->entries[StoreDeclaration::CACHE_ID_PREFIX . self::STORE]['tags']
        );
    }

    public function testAReadIsKeptInMemoryUntilForgotten(): void
    {
        $reader = $this->reader();
        $reader->forStore(self::STORE);
        $loads = $this->cache->loads;

        $reader->forStore(self::STORE);
        self::assertSame($loads, $this->cache->loads, 'The second read asks nothing of the cache.');

        $reader->forget();
        $reader->forStore(self::STORE);
        self::assertSame($loads + 1, $this->cache->loads);
        self::assertSame([self::STORE], $this->builder->builds, 'The cache answered after forgetting.');
    }

    public function testResettingTheStateForgetsToo(): void
    {
        $reader = $this->reader();
        $reader->forStore(self::STORE);
        $loads = $this->cache->loads;

        $reader->_resetState();
        $reader->forStore(self::STORE);

        self::assertSame($loads + 1, $this->cache->loads);
    }

    public function testAWarmCacheAnswersWithoutTheBuilderAndReadsBackEqual(): void
    {
        $this->reader()->forStore(self::STORE);
        $this->builder->declaration = $this->declaration('Changed');

        $read = $this->reader()->forStore(self::STORE);

        self::assertSame([self::STORE], $this->builder->builds);
        self::assertSame('Statistics', $read->getCategories()[0]->getName());
        self::assertSame('_ga', $read->getCategories()[0]->getTrackers()[0]->getPattern());
    }

    public function testAMalformedEntryIsIgnoredAndReplaced(): void
    {
        $id = StoreDeclaration::CACHE_ID_PREFIX . self::STORE;
        $this->cache->entries[$id] = ['data' => '{"v":1,"categories":"broken"}', 'tags' => []];

        $read = $this->reader()->forStore(self::STORE);

        self::assertSame($this->builder->declaration, $read);
        self::assertSame([self::STORE], $this->builder->builds);
        self::assertNotSame('{"v":1,"categories":"broken"}', $this->cache->entries[$id]['data']);
    }

    public function testADeclarationThatCannotBeBuiltIsNotCached(): void
    {
        $this->builder->failure = new PolicyUnavailableException(PolicyUnavailableReason::StoreEnvironment, 3);
        $reader = $this->reader();

        try {
            $reader->forStore(self::STORE);
            self::fail('A declaration was answered.');
        } catch (PolicyUnavailableException $exception) {
            self::assertSame(PolicyUnavailableReason::StoreEnvironment, $exception->getReason());
        }

        self::assertSame(0, $this->cache->saves);
        $this->builder->failure = null;
        self::assertSame($this->builder->declaration, $reader->forStore(self::STORE), 'The next read tries again.');
    }

    public function testEachStoreHasItsOwnEntry(): void
    {
        $reader = $this->reader();
        $reader->forStore(self::STORE);
        $reader->forStore(self::STORE + 1);

        self::assertSame([self::STORE, self::STORE + 1], $this->builder->builds);
        self::assertCount(2, $this->cache->entries);
    }

    private function reader(): StoreDeclaration
    {
        return new StoreDeclaration(
            $this->builder,
            $this->cache,
            new DeclarationDocument(
                new TrackerFields(new DeclarationTrackerFactoryFake()),
                new DeclarationCategoryFactoryFake(),
                new DeclarationDataFactoryFake()
            ),
            new PolicyCacheTag()
        );
    }

    private function declaration(string $name): DeclarationDataInterface
    {
        return (new DeclarationDataFactoryFake())->create([
            (new DeclarationCategoryFactoryFake())->create('statistics', false, $name, '', [
                (new DeclarationTrackerFactoryFake())->create('_ga', StorageKind::Cookie, 'Analytics', '', '', ''),
            ]),
        ]);
    }
}
