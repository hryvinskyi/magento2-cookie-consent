<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Category;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Model\Category\StoreCategoriesInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\LocaleWithoutWording;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\SecondStoreTranslation;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Read from the admin area, each store view gets its own language: a store whose locale differs reads the
 * translation its storefront has, the default store the source phrase, and typed texts win over both
 *
 * The second store's locale is one no translation file speaks, with one stored translation of the category's name,
 * so a phrase it has no translation of reads as the source phrase there too.
 */
class StoreCategoriesTest extends TestCase
{
    private const DESCRIPTION = 'These cookies help us understand how the store is used, so that we can improve it.';

    protected function tearDown(): void
    {
        SecondStoreTranslation::cleanCache();
    }

    #[AppArea('adminhtml')]
    #[AppIsolation(true)]
    #[DbIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', LocaleWithoutWording::LOCALE, ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testEachStoreReadsThePhraseInItsOwnLanguage(): void
    {
        LocaleWithoutWording::assertNoWordingFor([LocaleWithoutWording::STATISTICS, self::DESCRIPTION]);
        LocaleWithoutWording::writeStatistics();

        $second = $this->statistics(SecondStoreTranslation::storeId());
        $default = $this->statistics($this->defaultStoreId());

        self::assertSame(LocaleWithoutWording::STATISTICS_TRANSLATION, $second->getName());
        self::assertSame(self::DESCRIPTION, $second->getDescription(), 'No translation of it exists for the store.');
        self::assertSame('Statistics', $default->getName());
        self::assertSame(self::DESCRIPTION, $default->getDescription());
    }

    #[AppArea('adminhtml')]
    #[AppIsolation(true)]
    #[DbIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', LocaleWithoutWording::LOCALE, ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testADefaultTextWinsOverEveryTranslation(): void
    {
        LocaleWithoutWording::assertNoWordingFor([self::DESCRIPTION]);
        LocaleWithoutWording::writeStatistics();
        $this->repository()->save($this->repository()->getByCode('statistics')->setText(0, 'Stats', ''));

        $second = $this->statistics(SecondStoreTranslation::storeId());
        $default = $this->statistics($this->defaultStoreId());

        self::assertSame('Stats', $second->getName());
        self::assertSame('Stats', $default->getName());
        self::assertSame(self::DESCRIPTION, $second->getDescription(), 'The empty description falls through.');
    }

    #[AppArea('adminhtml')]
    #[AppIsolation(true)]
    #[DbIsolation(true)]
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('general/locale/code', LocaleWithoutWording::LOCALE, ScopeInterface::SCOPE_STORE, 'fixture_second_store')]
    public function testAStoreTextWinsOverTheDefaultText(): void
    {
        LocaleWithoutWording::writeStatistics();
        $this->repository()->save(
            $this->repository()->getByCode('statistics')
                ->setText(0, 'Stats', 'Typed description')
                ->setText(SecondStoreTranslation::storeId(), 'Statistik des Shops', '')
        );

        $second = $this->statistics(SecondStoreTranslation::storeId());
        $default = $this->statistics($this->defaultStoreId());

        self::assertSame('Statistik des Shops', $second->getName());
        self::assertSame('Typed description', $second->getDescription());
        self::assertSame('Stats', $default->getName());
    }

    private function statistics(int $storeId): PolicyCategoryInterface
    {
        $reader = Bootstrap::getObjectManager()->get(StoreCategoriesInterface::class);
        self::assertInstanceOf(StoreCategoriesInterface::class, $reader);
        foreach ($reader->forStore($storeId) as $category) {
            if ($category->getCode() === 'statistics') {
                return $category;
            }
        }

        self::fail('The statistics category is not among the active ones.');
    }

    private function defaultStoreId(): int
    {
        $storeManager = Bootstrap::getObjectManager()->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return (int) $storeManager->getDefaultStoreView()?->getId();
    }

    private function repository(): CategoryRepositoryInterface
    {
        $repository = Bootstrap::getObjectManager()->get(CategoryRepositoryInterface::class);
        self::assertInstanceOf(CategoryRepositoryInterface::class, $repository);

        return $repository;
    }
}
