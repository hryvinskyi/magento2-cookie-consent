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
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionReason;
use Hryvinskyi\CookieConsent\Model\Category\Category;
use Hryvinskyi\CookieConsent\Model\Category\CategoryBatchSave;
use Hryvinskyi\CookieConsent\Model\Category\CategoryWriterInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Category as CategoryResource;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RefusingPolicyRevision;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\RevisionHistoryRows;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A raise that fails after every category of a batch was written undoes all of them and its own row
 *
 * The batch's transaction must really roll back, which a nested one inside the framework's isolation never does, so
 * the test runs without isolation. It writes its own categories directly and removes them, and every revision row
 * above the one it found, when it ends.
 */
#[DbIsolation(false)]
class CategoryBatchSaveUndoTest extends TestCase
{
    private const ACTIVE = 'batch_undo_active';
    private const NEW = 'batch_undo_new';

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
        $this->rows()->connection()->insert(
            $this->categoryTable(),
            [
                Category::CODE => self::ACTIVE,
                Category::IS_ESSENTIAL => 0,
                Category::IS_ACTIVE => 1,
                Category::SORT_ORDER => 90,
                Category::NAME_PHRASE => 'Undo',
                Category::DESCRIPTION_PHRASE => 'A category the test writes and removes',
            ]
        );
    }

    protected function tearDown(): void
    {
        $this->deleteOwnCategories();
        $this->rows()->deleteAbove($this->highestBefore);
    }

    public function testARefusedRaiseUndoesEveryCategoryOfTheBatch(): void
    {
        $revisionRows = $this->rows()->all();
        $new = $this->factory()->create(self::NEW, 'New', 'New description', 91);

        try {
            $this->batch()->saveAll([$this->repository()->getByCode(self::ACTIVE)->setActive(false), $new]);
            self::fail('The batch was stored although its raise was refused.');
        } catch (InvalidRevisionException $exception) {
            self::assertSame(InvalidRevisionReason::Exhausted, $exception->getReason());
        }

        self::assertSame(0, $this->rows()->connection()->getTransactionLevel());
        self::assertSame(1, $this->storedActive(self::ACTIVE));
        self::assertNull($this->storedActive(self::NEW), 'The new category was stored.');
        self::assertNull($new->getId(), 'The new category kept the id of a rolled-back insert.');
        self::assertSame($revisionRows, $this->rows()->all());
    }

    /**
     * The real batch, with a write path whose every raise writes and is then refused
     */
    private function batch(): CategoryBatchSave
    {
        $writer = $this->objectManager->create(
            CategoryWriterInterface::class,
            ['revision' => $this->objectManager->create(RefusingPolicyRevision::class)]
        );
        $batch = $this->objectManager->create(CategoryBatchSave::class, ['writer' => $writer]);
        self::assertInstanceOf(CategoryBatchSave::class, $batch);

        return $batch;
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

    private function deleteOwnCategories(): void
    {
        $this->rows()->connection()->delete(
            $this->categoryTable(),
            [Category::CODE . ' IN (?)' => [self::ACTIVE, self::NEW]]
        );
    }

    private function categoryTable(): string
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);

        return $resource->getTableName(CategoryResource::TABLE);
    }

    private function repository(): CategoryRepositoryInterface
    {
        $repository = $this->objectManager->get(CategoryRepositoryInterface::class);
        self::assertInstanceOf(CategoryRepositoryInterface::class, $repository);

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
