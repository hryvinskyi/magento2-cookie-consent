<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\TrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Magento\PageCache\Model\Cache\Type as PageCache;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A committed tracker save or delete announces a policy change, so the next flush cleans what the stores cached;
 * a refused save, and no save at all, announce nothing
 *
 * Both cache types are switched on for the test and put back afterwards, emptied; the entries the test writes go
 * with them. What earlier tests of the run announced is flushed first, so only this test's writes count.
 */
#[DbIsolation(true)]
class TrackerPolicyChangeTest extends TestCase
{
    private const ENTRY = 'hryvinskyi_cookie_consent_test_tracker_policy';

    /**
     * @var list<CacheTypeSwitch>
     */
    private array $cacheTypes = [];

    protected function setUp(): void
    {
        $this->get(PolicyChangeInterface::class)->flush();
        $this->cacheTypes = [
            new CacheTypeSwitch(PageCache::TYPE_IDENTIFIER),
            new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER),
        ];
        $this->get(ConsentCacheInterface::class)->save(self::ENTRY, 'cached policy', [$this->defaultStoreTag()]);
    }

    protected function tearDown(): void
    {
        foreach ($this->cacheTypes as $cacheType) {
            $cacheType->restore();
        }
    }

    public function testASaveFollowedByAFlushCleansTheStoresCachedPolicy(): void
    {
        $this->repository()->save($this->factory()->manual('_cc_test_flush', StorageKind::Cookie, 'statistics'));
        self::assertSame('cached policy', $this->cached(), 'A save only announces.');

        $this->get(PolicyChangeInterface::class)->flush();

        self::assertNull($this->cached());
    }

    public function testADeleteFollowedByAFlushCleansTheStoresCachedPolicy(): void
    {
        $id = $this->repository()->save(
            $this->factory()->manual('_cc_test_flush', StorageKind::Cookie, 'statistics')
        )->getId();
        self::assertNotNull($id);
        $this->get(PolicyChangeInterface::class)->flush();
        $this->get(ConsentCacheInterface::class)->save(self::ENTRY, 'cached policy', [$this->defaultStoreTag()]);

        $this->repository()->deleteById($id);
        $this->get(PolicyChangeInterface::class)->flush();

        self::assertNull($this->cached());
    }

    public function testWithoutASaveNothingIsAnnounced(): void
    {
        $this->get(PolicyChangeInterface::class)->flush();

        self::assertSame('cached policy', $this->cached());
    }

    public function testARefusedSaveAnnouncesNothing(): void
    {
        try {
            $this->repository()->save($this->factory()->manual('_cc_test_flush', StorageKind::Cookie, 'unknown'));
            self::fail('A tracker of an unknown category was saved.');
        } catch (TrackerRuleException) {
            $this->get(PolicyChangeInterface::class)->flush();
        }

        self::assertSame('cached policy', $this->cached());
    }

    private function cached(): ?string
    {
        return $this->get(ConsentCacheInterface::class)->load(self::ENTRY);
    }

    private function defaultStoreTag(): string
    {
        $storeManager = $this->get(StoreManagerInterface::class);

        return $this->get(PolicyCacheTagInterface::class)->forStore(
            (int) $storeManager->getDefaultStoreView()?->getId()
        );
    }

    private function repository(): TrackerRepositoryInterface
    {
        return $this->get(TrackerRepositoryInterface::class);
    }

    private function factory(): TrackerFactoryInterface
    {
        return $this->get(TrackerFactoryInterface::class);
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
