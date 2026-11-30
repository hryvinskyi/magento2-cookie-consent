<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Category;

use Hryvinskyi\CookieConsent\Api\CategoryEditingInterface;
use Hryvinskyi\CookieConsent\Api\CategoryEditorListInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryEditorRowInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The declaration editor's category list through the real container and database: the counts of trackers and rules
 * per category, and a number of queries that does not grow with the categories
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class CategoryEditorListTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    public function testListsEveryCategoryInOrderWithTheEssentialOneFirst(): void
    {
        $code = $this->editing()->add('Listed last', 'At the end.')->getCode();

        $rows = $this->list()->forStore(0);

        self::assertTrue($rows[0]->isEssential());
        $last = end($rows);
        self::assertInstanceOf(CategoryEditorRowInterface::class, $last);
        self::assertSame($code, $last->getCode());
        self::assertSame('Listed last', $last->getDefaultText()?->getName());
        self::assertSame('', $last->getNamePhrase());
        self::assertSame(0, $last->getTrackerCount());
        self::assertSame(0, $last->getRuleCount());
    }

    public function testTheNumberOfQueriesIsTheSameFor2And12MoreCategories(): void
    {
        foreach (range(1, 2) as $index) {
            $this->editing()->add('Counted ' . $index, 'Counted for the queries.');
        }
        $withTwo = $this->queries();
        foreach (range(3, 12) as $index) {
            $this->editing()->add('Counted ' . $index, 'Counted for the queries.');
        }
        $withTwelve = $this->queries();

        self::assertSame($withTwo, $withTwelve);
        self::assertGreaterThan(0, $withTwo);
    }

    /**
     * The queries one listing of a store view runs, after one listing has warmed what is cached
     *
     * @return int
     */
    private function queries(): int
    {
        $storeId = $this->storeViewId();
        $this->list()->forStore($storeId);
        $resource = $this->objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);
        $connection = $resource->getConnection();
        self::assertInstanceOf(\Zend_Db_Adapter_Abstract::class, $connection);
        $profiler = $connection->getProfiler();
        $profiler->clear();
        $profiler->setEnabled(true);
        try {
            $this->list()->forStore($storeId);
        } finally {
            $profiler->setEnabled(false);
        }
        $count = $profiler->getTotalNumQueries();
        $profiler->clear();

        return $count;
    }

    private function storeViewId(): int
    {
        $stores = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $stores);

        return (int) $stores->getStore('default')->getId();
    }

    private function list(): CategoryEditorListInterface
    {
        $list = $this->objectManager->get(CategoryEditorListInterface::class);
        self::assertInstanceOf(CategoryEditorListInterface::class, $list);

        return $list;
    }

    private function editing(): CategoryEditingInterface
    {
        $editing = $this->objectManager->get(CategoryEditingInterface::class);
        self::assertInstanceOf(CategoryEditingInterface::class, $editing);

        return $editing;
    }
}
