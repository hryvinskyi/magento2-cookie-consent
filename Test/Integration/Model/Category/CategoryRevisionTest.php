<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Category;

use Hryvinskyi\CookieConsent\Api\CategoryFactoryInterface;
use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleReason;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RevisionHistoryRows;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The category repository raises the policy revision exactly when a write changes the set of active categories,
 * and records the cause and the category's code
 */
#[DbIsolation(true)]
class CategoryRevisionTest extends TestCase
{
    public function testANewActiveCategoryRaisesTheRevision(): void
    {
        $before = $this->revision()->current();

        $this->repository()->save($this->factory()->create('own', 'Own', 'Own description'));

        $this->assertRaisedOnce($before, 'category_added', 'own');
    }

    public function testANewInactiveCategoryLeavesTheRevision(): void
    {
        $before = $this->rows()->all();

        $this->repository()->save($this->factory()->create('own', 'Own', 'Own description', 0, false));

        self::assertSame($before, $this->rows()->all());
    }

    public function testDeactivatingACategoryRaisesTheRevision(): void
    {
        $before = $this->revision()->current();

        $this->repository()->save($this->repository()->getByCode('statistics')->setActive(false));

        $this->assertRaisedOnce($before, 'category_deactivated', 'statistics');
    }

    public function testActivatingACategoryRaisesTheRevision(): void
    {
        $this->repository()->save($this->repository()->getByCode('statistics')->setActive(false));
        $before = $this->revision()->current();

        $this->repository()->save($this->repository()->getByCode('statistics')->setActive(true));

        $this->assertRaisedOnce($before, 'category_activated', 'statistics');
    }

    public function testDeletingAnActiveCategoryRaisesTheRevision(): void
    {
        $before = $this->revision()->current();

        $this->repository()->deleteByCode('marketing');

        $this->assertRaisedOnce($before, 'category_removed', 'marketing');
    }

    public function testDeletingAnInactiveCategoryLeavesTheRevision(): void
    {
        $this->repository()->save($this->repository()->getByCode('marketing')->setActive(false));
        $before = $this->rows()->all();

        $this->repository()->deleteByCode('marketing');

        self::assertSame($before, $this->rows()->all());
    }

    public function testChangingATextOrTheSortOrderLeavesTheRevision(): void
    {
        $before = $this->rows()->all();
        $repository = $this->repository();

        $repository->save($repository->getByCode('statistics')->setText(0, 'Stats', 'How the store is used'));
        $repository->save($repository->getByCode('statistics')->setSortOrder(35));
        $repository->save($repository->getByCode('statistics')->removeText(0));

        self::assertSame(35, $repository->getByCode('statistics')->getSortOrder());
        self::assertSame($before, $this->rows()->all());
    }

    public function testARefusedSaveLeavesTheRevisionAndTheCategory(): void
    {
        $before = $this->rows()->all();

        try {
            $this->repository()->save($this->repository()->getByCode('necessary')->setActive(false));
            self::fail('The essential category was deactivated.');
        } catch (CategoryRuleException $exception) {
            self::assertSame(CategoryRuleReason::EssentialInactive, $exception->getReason());
        }

        self::assertSame($before, $this->rows()->all());
        self::assertTrue($this->repository()->getByCode('necessary')->isActive());
    }

    /**
     * Exactly one row was added since the revision was $before, it is the current revision, and it carries the
     * cause and the code
     */
    private function assertRaisedOnce(int $before, string $cause, string $code): void
    {
        $added = $this->rows()->above($before);
        self::assertCount(1, $added);
        self::assertGreaterThan($before, $added[0]['revision']);
        self::assertSame(['revision' => $this->revision()->current(), 'cause' => $cause, 'detail' => $code], $added[0]);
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
}
