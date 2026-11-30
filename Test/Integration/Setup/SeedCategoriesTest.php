<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Setup;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Category;
use Hryvinskyi\CookieConsent\Setup\Patch\Data\SeedCategories;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The installation holds the four shipped categories, worded by their phrases, and no text
 */
#[DbIsolation(true)]
class SeedCategoriesTest extends TestCase
{
    public function testTheFourCategoriesAreInstalledAsShipped(): void
    {
        self::assertSame(
            [
                [
                    'code' => 'necessary',
                    'is_essential' => '1',
                    'is_active' => '1',
                    'sort_order' => '10',
                    'name_phrase' => 'Necessary',
                    'description_phrase' => 'These cookies make the store work: they keep your cart, your sign-in'
                        . ' and your privacy choices. They cannot be switched off.',
                ],
                [
                    'code' => 'preferences',
                    'is_essential' => '0',
                    'is_active' => '1',
                    'sort_order' => '20',
                    'name_phrase' => 'Preferences',
                    'description_phrase' => 'These cookies remember choices you make, such as your language or'
                        . ' currency, so you do not have to make them again.',
                ],
                [
                    'code' => 'statistics',
                    'is_essential' => '0',
                    'is_active' => '1',
                    'sort_order' => '30',
                    'name_phrase' => 'Statistics',
                    'description_phrase' => 'These cookies help us understand how the store is used, so that we can'
                        . ' improve it.',
                ],
                [
                    'code' => 'marketing',
                    'is_essential' => '0',
                    'is_active' => '1',
                    'sort_order' => '40',
                    'name_phrase' => 'Marketing',
                    'description_phrase' => 'These cookies are used to show you advertising that matches your'
                        . ' interests, here and on other sites, and to measure how it performs.',
                ],
            ],
            $this->categoryRows()
        );
        self::assertSame(0, $this->textCount(), 'A default text would shadow every translation.');
    }

    public function testApplyingThePatchAgainChangesNothing(): void
    {
        $before = $this->categoryRows();

        $patch = Bootstrap::getObjectManager()->create(SeedCategories::class);
        self::assertInstanceOf(SeedCategories::class, $patch);
        $patch->apply();

        self::assertSame($before, $this->categoryRows());
        self::assertSame(0, $this->textCount());
    }

    /**
     * @return list<array<mixed>>
     */
    private function categoryRows(): array
    {
        $connection = $this->resource()->getConnection();
        $select = $connection->select()
            ->from(
                $this->resource()->getTableName(Category::TABLE),
                ['code', 'is_essential', 'is_active', 'sort_order', 'name_phrase', 'description_phrase']
            )
            ->order('sort_order');

        return array_values(array_filter($connection->fetchAll($select), 'is_array'));
    }

    private function textCount(): int
    {
        $connection = $this->resource()->getConnection();

        return (int) $connection->fetchOne(
            $connection->select()->from($this->resource()->getTableName(Category::TEXT_TABLE), ['COUNT(*)'])
        );
    }

    private function resource(): ResourceConnection
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);

        return $resource;
    }
}
