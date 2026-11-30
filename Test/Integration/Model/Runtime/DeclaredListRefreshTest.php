<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheStorage;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Model\PolicyChange\CleanCaches;
use Hryvinskyi\CookieConsent\Model\Runtime\DeclaredList;
use Hryvinskyi\CookieConsent\Model\Runtime\DeclaredListInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Cache\Fixture\TagBlindConsentCache;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Every change to the declaration reaches the declared list the storefront prints on its next request: a tracker
 * added, edited or removed is announced as a policy change, and the change's flush outdates the cached list, also when
 * the cache backend's tag index no longer knows the list's entry
 *
 * The module's cache type is switched on for the test and put back afterwards, emptied. Every tracker the test saves
 * goes with the test's transaction.
 */
#[DbIsolation(true)]
class DeclaredListRefreshTest extends TestCase
{
    private const PATTERN = '_cc_test_declared_list_refresh';

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var CacheTypeSwitch
     */
    private CacheTypeSwitch $cacheType;

    /**
     * @var int
     */
    private int $storeId;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->get(PolicyChangeInterface::class)->flush();
        $this->cacheType = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        $this->storeId = (int) $this->get(StoreManagerInterface::class)->getDefaultStoreView()?->getId();
    }

    protected function tearDown(): void
    {
        $this->get(PolicyChangeInterface::class)->flush();
        $this->cacheType->restore();
    }

    public function testATrackerAddedEditedAndRemovedReachesTheNextRequestsDeclaredList(): void
    {
        self::assertNotContains(self::PATTERN, $this->patternsOfTheNextRequest(), 'the list is cached without it');

        $tracker = $this->trackers()->save(
            $this->get(TrackerFactoryInterface::class)->manual(self::PATTERN, StorageKind::Cookie, 'statistics')
        );
        $this->get(PolicyChangeInterface::class)->flush();
        self::assertContains([self::PATTERN, 'cookie', 'statistics'], $this->listOfTheNextRequest());

        $tracker->setCategoryCode('marketing');
        $this->trackers()->save($tracker);
        $this->get(PolicyChangeInterface::class)->flush();
        self::assertContains([self::PATTERN, 'cookie', 'marketing'], $this->listOfTheNextRequest());

        $id = $tracker->getId();
        self::assertNotNull($id);
        $this->trackers()->deleteById((int) $id);
        $this->get(PolicyChangeInterface::class)->flush();
        self::assertNotContains(self::PATTERN, $this->patternsOfTheNextRequest());
    }

    public function testTheFlushOutdatesTheCachedListWhenTheBackendCleanFindsNothing(): void
    {
        $type = $this->objectManager->create(TagBlindConsentCache::class);
        self::assertInstanceOf(TagBlindConsentCache::class, $type);
        $before = $this->blindList($type);
        self::assertNotContains(self::PATTERN, $this->patterns($before->forStore($this->storeId)));

        $this->trackers()->save(
            $this->get(TrackerFactoryInterface::class)->manual(self::PATTERN, StorageKind::Cookie, 'statistics')
        );
        $clean = $this->objectManager->create(CleanCaches::class, [
            'cache' => $this->objectManager->create(ConsentCacheStorage::class, ['cache' => $type]),
            'memos' => [],
        ]);
        self::assertInstanceOf(CleanCaches::class, $clean);
        $clean->apply([$this->storeId]);

        self::assertContains(self::PATTERN, $this->patterns($this->blindList($type)->forStore($this->storeId)));
    }

    /**
     * The default store's declared list as the next request reads it: what this request kept in memory is forgotten
     *
     * @return list<array{string, string, string}>
     */
    private function listOfTheNextRequest(): array
    {
        $list = $this->get(DeclaredListInterface::class);
        self::assertInstanceOf(DeclaredList::class, $list);
        $list->_resetState();
        $cache = $this->get(ConsentCacheInterface::class);
        self::assertInstanceOf(ConsentCacheStorage::class, $cache);
        $cache->_resetState();

        return $list->forStore($this->storeId);
    }

    /**
     * @return list<string>
     */
    private function patternsOfTheNextRequest(): array
    {
        return $this->patterns($this->listOfTheNextRequest());
    }

    /**
     * A declared list as a new request builds it, over a cache type whose backend cleans find nothing
     *
     * @param TagBlindConsentCache $type
     * @return DeclaredList
     */
    private function blindList(TagBlindConsentCache $type): DeclaredList
    {
        $list = $this->objectManager->create(DeclaredList::class, [
            'cache' => $this->objectManager->create(ConsentCacheStorage::class, ['cache' => $type]),
        ]);
        self::assertInstanceOf(DeclaredList::class, $list);

        return $list;
    }

    /**
     * @param list<array{string, string, string}> $list
     * @return list<string>
     */
    private function patterns(array $list): array
    {
        return array_map(static fn (array $entry): string => $entry[0], $list);
    }

    private function trackers(): TrackerRepositoryInterface
    {
        return $this->get(TrackerRepositoryInterface::class);
    }

    /**
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $instance = $this->objectManager->get($type);
        self::assertInstanceOf($type, $instance);

        return $instance;
    }
}
