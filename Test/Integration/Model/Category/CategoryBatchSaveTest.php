<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Category;

use Hryvinskyi\CookieConsent\Api\CategoryBatchSaveInterface;
use Hryvinskyi\CookieConsent\Api\CategoryFactoryInterface;
use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryBatchException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleReason;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RevisionHistoryRows;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A save of several categories through the real container and tables: one revision row for a change in several
 * places, none for the same save again, and nothing at all when a category is refused
 */
#[DbIsolation(true)]
class CategoryBatchSaveTest extends TestCase
{
    public function testSwitchingTwoCategoriesOffAndEditingATextWritesOneRevisionRow(): void
    {
        $before = $this->revision()->current();

        $listed = $this->batch()->saveAll($this->switchOffAndEdit());

        $added = $this->rows()->above($before);
        self::assertCount(1, $added);
        self::assertSame(
            [
                'revision' => $this->revision()->current(),
                'cause' => 'categories_changed',
                'detail' => 'marketing,statistics',
            ],
            $added[0]
        );
        self::assertFalse($this->repository()->getByCode('statistics')->isActive());
        self::assertFalse($this->repository()->getByCode('marketing')->isActive());
        self::assertSame('Needed', $this->repository()->getByCode('necessary')->getText(1)?->getName());
        self::assertSame($this->codes($this->repository()->getList()), $this->codes($listed));
    }

    public function testTheSameSaveAgainWritesNoRevisionRow(): void
    {
        $this->batch()->saveAll($this->switchOffAndEdit());
        $before = $this->rows()->all();

        $this->batch()->saveAll($this->switchOffAndEdit());

        self::assertSame($before, $this->rows()->all());
    }

    public function testAReorderWritesNoRevisionRow(): void
    {
        $before = $this->rows()->all();

        $this->batch()->saveAll([
            $this->repository()->getByCode('marketing')->setSortOrder(5),
            $this->repository()->getByCode('statistics')->setSortOrder(6),
        ]);

        self::assertSame($before, $this->rows()->all());
        self::assertSame(5, $this->repository()->getByCode('marketing')->getSortOrder());
    }

    public function testANewActiveCategoryRaisesWithItsOwnCause(): void
    {
        $before = $this->revision()->current();

        $this->batch()->saveAll([$this->factory()->create('own', 'Own', 'Own description', 70)]);

        $added = $this->rows()->above($before);
        self::assertCount(1, $added);
        self::assertSame(['category_added', 'own'], [$added[0]['cause'], $added[0]['detail']]);
        self::assertTrue($this->repository()->getByCode('own')->isActive());
    }

    public function testOneRefusedCategoryStoresNothingAndRaisesNothing(): void
    {
        $before = $this->rows()->all();

        try {
            $this->batch()->saveAll([
                $this->repository()->getByCode('statistics')->setActive(false),
                $this->factory()->create('own', 'Own', 'Own description'),
                $this->repository()->getByCode('necessary')->setActive(false),
            ]);
            self::fail('The essential category was deactivated.');
        } catch (CategoryBatchException $exception) {
            self::assertSame('necessary', $exception->getCategoryCode());
            self::assertSame(CategoryRuleReason::EssentialInactive, $exception->getReason());
        }

        self::assertSame($before, $this->rows()->all());
        self::assertTrue($this->repository()->getByCode('statistics')->isActive());
        self::assertNotContains('own', $this->codes($this->repository()->getList()));
    }

    /**
     * Statistics and marketing switched off, and a store view's text for the essential category
     *
     * @return list<CategoryInterface>
     */
    private function switchOffAndEdit(): array
    {
        return [
            $this->repository()->getByCode('statistics')->setActive(false),
            $this->repository()->getByCode('marketing')->setActive(false),
            $this->repository()->getByCode('necessary')->setText(1, 'Needed', 'Always on'),
        ];
    }

    /**
     * @param list<CategoryInterface> $categories
     * @return list<string>
     */
    private function codes(array $categories): array
    {
        return array_map(static fn (CategoryInterface $category): string => $category->getCode(), $categories);
    }

    private function batch(): CategoryBatchSaveInterface
    {
        $batch = Bootstrap::getObjectManager()->get(CategoryBatchSaveInterface::class);
        self::assertInstanceOf(CategoryBatchSaveInterface::class, $batch);

        return $batch;
    }

    private function repository(): CategoryRepositoryInterface
    {
        $repository = Bootstrap::getObjectManager()->get(CategoryRepositoryInterface::class);
        self::assertInstanceOf(CategoryRepositoryInterface::class, $repository);

        return $repository;
    }

    private function factory(): CategoryFactoryInterface
    {
        $factory = Bootstrap::getObjectManager()->get(CategoryFactoryInterface::class);
        self::assertInstanceOf(CategoryFactoryInterface::class, $factory);

        return $factory;
    }

    private function revision(): PolicyRevisionInterface
    {
        $revision = Bootstrap::getObjectManager()->get(PolicyRevisionInterface::class);
        self::assertInstanceOf(PolicyRevisionInterface::class, $revision);

        return $revision;
    }

    private function rows(): RevisionHistoryRows
    {
        $rows = Bootstrap::getObjectManager()->get(RevisionHistoryRows::class);
        self::assertInstanceOf(RevisionHistoryRows::class, $rows);

        return $rows;
    }
}
