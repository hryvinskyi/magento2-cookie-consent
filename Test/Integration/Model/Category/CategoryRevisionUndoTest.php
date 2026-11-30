<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Category;

use Hryvinskyi\CookieConsent\Api\CategoryFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionReason;
use Hryvinskyi\CookieConsent\Model\Category\Category;
use Hryvinskyi\CookieConsent\Model\Category\CategoryRepository;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Category as CategoryResource;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RefusingPolicyRevision;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RevisionHistoryRows;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A raise that fails after it wrote undoes the category write and its own row: both are in one transaction
 *
 * The repository's transaction must really roll back, which a nested one inside the framework's isolation never
 * does, so the test runs without isolation. It writes its own categories directly and removes them, and every
 * revision row above the one it found, when it ends.
 */
#[DbIsolation(false)]
class CategoryRevisionUndoTest extends TestCase
{
    private const ACTIVE = 'undo_active';
    private const INACTIVE = 'undo_inactive';
    private const NEW = 'undo_new';

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * @var int|null the highest revision before the test
     */
    private ?int $highestBefore = null;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->highestBefore = $this->rows()->highest();
        $this->deleteOwnCategories();
        foreach ([self::ACTIVE => 1, self::INACTIVE => 0] as $code => $active) {
            $this->rows()->connection()->insert(
                $this->categoryTable(),
                [
                    Category::CODE => $code,
                    Category::IS_ESSENTIAL => 0,
                    Category::IS_ACTIVE => $active,
                    Category::SORT_ORDER => 90,
                    Category::NAME_PHRASE => 'Undo',
                    Category::DESCRIPTION_PHRASE => 'A category the test writes and removes',
                ]
            );
        }
    }

    protected function tearDown(): void
    {
        $this->deleteOwnCategories();
        $this->rows()->deleteAbove($this->highestBefore);
    }

    public function testARefusedRaiseUndoesANewCategory(): void
    {
        $current = $this->current();
        $category = $this->factory()->create(self::NEW, 'New', 'New description');

        $this->assertRefused(fn () => $this->repository()->save($category));

        self::assertNull($this->storedActive(self::NEW), 'The new category was stored.');
        self::assertNull($category->getId(), 'The category kept the id of a rolled-back insert.');
        self::assertSame($current, $this->current());
    }

    public function testARefusedRaiseUndoesADeactivation(): void
    {
        $current = $this->current();

        $this->assertRefused(
            fn () => $this->repository()->save($this->repository()->getByCode(self::ACTIVE)->setActive(false))
        );

        self::assertSame(1, $this->storedActive(self::ACTIVE));
        self::assertSame($current, $this->current());
    }

    public function testARefusedRaiseUndoesADelete(): void
    {
        $current = $this->current();

        $this->assertRefused(fn () => $this->repository()->deleteByCode(self::ACTIVE));

        self::assertSame(1, $this->storedActive(self::ACTIVE));
        self::assertSame($current, $this->current());
    }

    public function testAWriteThatRaisesNothingIsStored(): void
    {
        $current = $this->current();

        $this->repository()->save($this->repository()->getByCode(self::INACTIVE)->setSortOrder(95));
        $this->repository()->deleteByCode(self::INACTIVE);

        self::assertNull($this->storedActive(self::INACTIVE));
        self::assertSame($current, $this->current());
        self::assertSame(0, $this->rows()->connection()->getTransactionLevel());
    }

    /**
     * The write is refused as exhausted and leaves no transaction open
     *
     * @param callable(): mixed $write
     */
    private function assertRefused(callable $write): void
    {
        try {
            $write();
            self::fail('The write was stored although its raise was refused.');
        } catch (InvalidRevisionException $exception) {
            self::assertSame(InvalidRevisionReason::Exhausted, $exception->getReason());
        }
        self::assertSame(0, $this->rows()->connection()->getTransactionLevel());
    }

    /**
     * The stored active flag of the category with this code
     *
     * @return int|null null when no category has the code
     */
    private function storedActive(string $code): ?int
    {
        $connection = $this->rows()->connection();
        $active = $connection->fetchOne(
            $connection->select()
                ->from($this->categoryTable(), [Category::IS_ACTIVE])
                ->where(Category::CODE . ' = ?', $code)
        );

        return is_numeric($active) ? (int) $active : null;
    }

    private function current(): int
    {
        return $this->rows()->highest() ?? 1;
    }

    private function deleteOwnCategories(): void
    {
        $this->rows()->connection()->delete(
            $this->categoryTable(),
            [Category::CODE . ' IN (?)' => [self::ACTIVE, self::INACTIVE, self::NEW]]
        );
    }

    private function categoryTable(): string
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);

        return $resource->getTableName(CategoryResource::TABLE);
    }

    /**
     * The real repository, with a policy revision whose every raise writes and is then refused
     */
    private function repository(): CategoryRepository
    {
        $repository = $this->objectManager->create(
            CategoryRepository::class,
            ['revision' => $this->objectManager->create(RefusingPolicyRevision::class)]
        );
        self::assertInstanceOf(CategoryRepository::class, $repository);

        return $repository;
    }

    private function factory(): CategoryFactoryInterface
    {
        $factory = $this->objectManager->get(CategoryFactoryInterface::class);
        self::assertInstanceOf(CategoryFactoryInterface::class, $factory);

        return $factory;
    }

    private function rows(): RevisionHistoryRows
    {
        $rows = $this->objectManager->get(RevisionHistoryRows::class);
        self::assertInstanceOf(RevisionHistoryRows::class, $rows);

        return $rows;
    }
}
