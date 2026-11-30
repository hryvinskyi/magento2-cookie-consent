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
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleReason;
use Hryvinskyi\CookieConsent\Model\Category\Category;
use Hryvinskyi\CookieConsent\Model\Category\CategoryRepository;
use Hryvinskyi\CookieConsent\Model\Category\CategoryRules;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Category as CategoryResource;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\FixedCategoryUsage;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\CodeBlindCategoryResource;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Categories are stored, read and deleted through the real container and database, and the rules refuse what
 * they must with their reason
 */
#[DbIsolation(true)]
class CategoryRepositoryTest extends TestCase
{
    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    protected function tearDown(): void
    {
        $this->profiler()->setEnabled(false);
    }

    public function testAMerchantCategoryIsCreatedWithADefaultTextAndReadBack(): void
    {
        $saved = $this->repository()->save($this->factory()->create('own', ' Own ', 'Own description', 50));
        $read = $this->repository()->getByCode('own');

        self::assertNotNull($saved->getId());
        self::assertSame($saved->getId(), $read->getId());
        self::assertSame('own', $read->getCode());
        self::assertFalse($read->isEssential());
        self::assertTrue($read->isActive());
        self::assertSame(50, $read->getSortOrder());
        self::assertSame('', $read->getNamePhrase());
        self::assertSame('', $read->getDescriptionPhrase());
        self::assertSame([0], array_keys($read->getTexts()));
        $text = $read->getText(0);
        self::assertNotNull($text);
        self::assertSame('Own', $text->getName(), 'The name is trimmed.');
        self::assertSame('Own description', $text->getDescription());
    }

    public function testAnUnknownCodeIsNoSuchEntity(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->repository()->getByCode('unknown');
    }

    public function testADuplicateCodeIsRefused(): void
    {
        $this->repository()->save($this->factory()->create('own', 'Own', 'Own description'));

        $this->assertSaveRefused(
            CategoryRuleReason::CodeTaken,
            $this->factory()->create('own', 'Other', 'Other description')
        );
    }

    public function testADuplicateTheCheckMissedIsReportedAsTheCodeTaken(): void
    {
        $repository = $this->objectManager->create(
            CategoryRepository::class,
            ['resource' => $this->objectManager->create(CodeBlindCategoryResource::class)]
        );
        self::assertInstanceOf(CategoryRepository::class, $repository);

        try {
            $repository->save($this->factory()->create('statistics', 'Statistics', 'A second one'));
            self::fail('The duplicate code was stored.');
        } catch (CategoryRuleException $exception) {
            self::assertSame(CategoryRuleReason::CodeTaken, $exception->getReason());
        }
    }

    public function testASecondEssentialCategoryIsRefused(): void
    {
        $category = $this->factory()->create('own', 'Own', 'Own description');
        self::assertInstanceOf(Category::class, $category);
        $category->setData(Category::IS_ESSENTIAL, 1);

        $this->assertSaveRefused(CategoryRuleReason::EssentialNew, $category);
    }

    public function testTheEssentialCategoryCannotBeDeactivated(): void
    {
        $this->assertSaveRefused(
            CategoryRuleReason::EssentialInactive,
            $this->repository()->getByCode('necessary')->setActive(false)
        );
    }

    public function testTheEssentialCategoryCannotBeDeleted(): void
    {
        try {
            $this->repository()->deleteByCode('necessary');
            self::fail('The essential category was deleted.');
        } catch (CategoryRuleException $exception) {
            self::assertSame(CategoryRuleReason::EssentialDeleted, $exception->getReason());
        }
        self::assertTrue($this->repository()->getByCode('necessary')->isEssential());
    }

    public function testATextForAnUnknownStoreIsRefused(): void
    {
        $this->assertSaveRefused(
            CategoryRuleReason::TextStore,
            $this->repository()->getByCode('statistics')->setText($this->unknownStoreId(), 'Stats', '')
        );
    }

    public function testAThirtyThirdActiveCategoryIsRefused(): void
    {
        $active = count(array_filter(
            $this->repository()->getList(),
            static fn (CategoryInterface $category): bool => $category->isActive()
        ));
        for ($index = $active; $index < CategoryRules::MAX_ACTIVE; $index++) {
            $this->repository()->save($this->factory()->create('own_' . $index, 'Own ' . $index, 'Description'));
        }

        $this->assertSaveRefused(
            CategoryRuleReason::TooManyActive,
            $this->factory()->create('one_too_many', 'One too many', 'Description')
        );
        $this->repository()->save($this->factory()->create('inactive', 'Inactive', 'Description', 0, false));
    }

    public function testAStoreTextIsSavedReplacedAndRemoved(): void
    {
        $storeId = $this->defaultStoreId();
        $repository = $this->repository();

        $repository->save($repository->getByCode('statistics')->setText($storeId, 'Store stats', 'Store text'));
        $saved = $repository->getByCode('statistics');
        $savedText = $saved->getText($storeId);
        self::assertNotNull($savedText);
        self::assertSame('Store stats', $savedText->getName());
        self::assertSame('Store text', $savedText->getDescription());

        $repository->save($saved->setText($storeId, 'Replaced', ''));
        $replaced = $repository->getByCode('statistics');
        $replacedText = $replaced->getText($storeId);
        self::assertNotNull($replacedText);
        self::assertSame('Replaced', $replacedText->getName());
        self::assertSame('', $replacedText->getDescription());
        self::assertSame(1, $this->textRowCount($replaced));

        $repository->save($replaced->removeText($storeId));
        self::assertNull($repository->getByCode('statistics')->getText($storeId));
        self::assertSame(0, $this->textRowCount($replaced));
    }

    public function testDeletingACategoryRemovesItsTexts(): void
    {
        $saved = $this->repository()->save(
            $this->factory()->create('own', 'Own', 'Own description')->setText($this->defaultStoreId(), 'Mine', '')
        );
        self::assertSame(2, $this->textRowCount($saved));

        $this->repository()->deleteByCode('own');

        self::assertSame(0, $this->textRowCount($saved));
        $this->expectException(NoSuchEntityException::class);
        $this->repository()->getByCode('own');
    }

    public function testTheListIsReadInTwoQueriesHoweverManyCategoriesExist(): void
    {
        $seeded = $this->selectsDuring(fn (): int => count($this->repository()->getList()));

        for ($index = 0; $index < 5; $index++) {
            $this->repository()->save(
                $this->factory()->create('own_' . $index, 'Own ' . $index, 'Description', $index)
                    ->setText($this->defaultStoreId(), 'Store ' . $index, '')
            );
        }
        $grown = $this->selectsDuring(fn (): int => count($this->repository()->getList()));

        self::assertSame([4, 2], $seeded);
        self::assertSame([9, 2], $grown);
    }

    public function testTheListIsOrderedBySortOrderThenCode(): void
    {
        $this->repository()->save($this->factory()->create('zeta', 'Zeta', 'Description', 30));
        $this->repository()->save($this->factory()->create('alpha', 'Alpha', 'Description', 30));

        self::assertSame(
            ['necessary', 'preferences', 'alpha', 'statistics', 'zeta', 'marketing'],
            array_map(
                static fn (CategoryInterface $category): string => $category->getCode(),
                $this->repository()->getList()
            )
        );
    }

    public function testAUsageItemContributedToThePoolBlocksADelete(): void
    {
        $rules = $this->objectManager->create(
            CategoryRules::class,
            ['usages' => ['test' => new FixedCategoryUsage(['marketing'])]]
        );
        $repository = $this->objectManager->create(CategoryRepository::class, ['rules' => $rules]);
        self::assertInstanceOf(CategoryRepository::class, $repository);

        try {
            $repository->deleteByCode('marketing');
            self::fail('A category in use was deleted.');
        } catch (CategoryRuleException $exception) {
            self::assertSame(CategoryRuleReason::InUse, $exception->getReason());
        }
        $repository->deleteByCode('statistics');
        self::assertSame('marketing', $this->repository()->getByCode('marketing')->getCode());
    }

    private function assertSaveRefused(CategoryRuleReason $reason, CategoryInterface $category): void
    {
        try {
            $this->repository()->save($category);
            self::fail('The category was saved.');
        } catch (CategoryRuleException $exception) {
            self::assertSame($reason, $exception->getReason());
        }
    }

    /**
     * The number of rows the reader returned and of SELECT queries it ran
     *
     * @param callable(): int $read
     * @return array{0: int, 1: int}
     */
    private function selectsDuring(callable $read): array
    {
        $profiler = $this->profiler();
        $profiler->clear();
        $profiler->setEnabled(true);
        $count = $read();
        $profiler->setEnabled(false);

        return [$count, (int) $profiler->getTotalNumQueries(\Zend_Db_Profiler::SELECT)];
    }

    private function profiler(): \Zend_Db_Profiler
    {
        $connection = $this->connection();
        self::assertInstanceOf(\Zend_Db_Adapter_Abstract::class, $connection);

        return $connection->getProfiler();
    }

    private function textRowCount(CategoryInterface $category): int
    {
        $connection = $this->connection();

        return (int) $connection->fetchOne(
            $connection->select()
                ->from($connection->getTableName(CategoryResource::TEXT_TABLE), ['COUNT(*)'])
                ->where('category_id = ?', (int) $category->getId())
        );
    }

    private function defaultStoreId(): int
    {
        return (int) $this->storeManager()->getDefaultStoreView()?->getId();
    }

    private function unknownStoreId(): int
    {
        $ids = array_map(
            static fn (StoreInterface $store): int => (int) $store->getId(),
            $this->storeManager()->getStores(true)
        );

        return max([0, ...$ids]) + 100;
    }

    private function storeManager(): StoreManagerInterface
    {
        $storeManager = $this->objectManager->get(StoreManagerInterface::class);
        self::assertInstanceOf(StoreManagerInterface::class, $storeManager);

        return $storeManager;
    }

    private function connection(): AdapterInterface
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        self::assertInstanceOf(ResourceConnection::class, $resource);

        return $resource->getConnection();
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
}
