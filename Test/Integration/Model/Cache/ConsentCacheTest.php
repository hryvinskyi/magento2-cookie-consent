<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Cache;

use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheStorage;
use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CacheTypeSwitch;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Cache\Fixture\TagBlindConsentCache;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\DataObject;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The module's cache type as Cache Management and the container see it
 */
class ConsentCacheTest extends TestCase
{
    public function testTheTypeIsListedInCacheManagement(): void
    {
        $typeList = Bootstrap::getObjectManager()->get(TypeListInterface::class);
        self::assertInstanceOf(TypeListInterface::class, $typeList);

        $types = $typeList->getTypes();
        self::assertArrayHasKey(ConsentCache::TYPE_IDENTIFIER, $types);
        $type = $types[ConsentCache::TYPE_IDENTIFIER];
        self::assertInstanceOf(DataObject::class, $type);
        self::assertSame('Cookie Consent', $this->text($type->getData('cache_type')));
        self::assertSame(
            'The consent policy and cookie declaration of each store',
            $this->text($type->getData('description'))
        );
        self::assertSame(ConsentCache::CACHE_TAG, $type->getData('tags'));
    }

    public function testCleaningTheTypeRemovesItsEntriesAndCleaningATagOnlyThatTagsEntries(): void
    {
        $switch = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        try {
            $cache = Bootstrap::getObjectManager()->get(ConsentCacheInterface::class);
            self::assertInstanceOf(ConsentCacheInterface::class, $cache);

            $cache->save('hryvinskyi_cookie_consent_test_one', 'one', ['hryvinskyi_cookie_consent_test_a']);
            $cache->save('hryvinskyi_cookie_consent_test_two', 'two', ['hryvinskyi_cookie_consent_test_b']);
            $cache->cleanTags(['hryvinskyi_cookie_consent_test_a']);

            self::assertNull($cache->load('hryvinskyi_cookie_consent_test_one'));
            self::assertSame('two', $cache->load('hryvinskyi_cookie_consent_test_two'));

            $typeList = Bootstrap::getObjectManager()->get(TypeListInterface::class);
            self::assertInstanceOf(TypeListInterface::class, $typeList);
            $typeList->cleanType(ConsentCache::TYPE_IDENTIFIER);

            self::assertNull($cache->load('hryvinskyi_cookie_consent_test_two'));
        } finally {
            $switch->restore();
        }
    }

    public function testCleaningATagOrTheTypeOutdatesEntriesTheBackendCleanCannotFind(): void
    {
        $switch = new CacheTypeSwitch(ConsentCache::TYPE_IDENTIFIER);
        try {
            $type = Bootstrap::getObjectManager()->create(TagBlindConsentCache::class);
            self::assertInstanceOf(TagBlindConsentCache::class, $type);
            $storage = fn (): ConsentCacheStorage => $this->storageOver($type);

            $storage()->save('hryvinskyi_cookie_consent_test_one', 'one', ['hryvinskyi_cookie_consent_test_a']);
            self::assertSame('one', $storage()->load('hryvinskyi_cookie_consent_test_one'));
            $storage()->save('hryvinskyi_cookie_consent_test_two', 'two', ['hryvinskyi_cookie_consent_test_b']);
            $storage()->cleanTags(['hryvinskyi_cookie_consent_test_a']);
            self::assertNull($storage()->load('hryvinskyi_cookie_consent_test_one'));
            self::assertSame('two', $storage()->load('hryvinskyi_cookie_consent_test_two'));
            $type->clean();
            self::assertNull($storage()->load('hryvinskyi_cookie_consent_test_two'));
        } finally {
            $switch->restore();
        }
    }

    /**
     * The module's cache storage as a new request builds it, over the cache type given
     *
     * @param ConsentCache $type
     * @return ConsentCacheStorage
     */
    private function storageOver(ConsentCache $type): ConsentCacheStorage
    {
        $storage = Bootstrap::getObjectManager()->create(ConsentCacheStorage::class, ['cache' => $type]);
        self::assertInstanceOf(ConsentCacheStorage::class, $storage);

        return $storage;
    }

    /**
     * A label as text, whether the type list holds it as a string or as a phrase
     *
     * @param mixed $label
     * @return string
     */
    private function text(mixed $label): string
    {
        self::assertTrue(is_string($label) || $label instanceof \Stringable);

        return (string) $label;
    }
}
