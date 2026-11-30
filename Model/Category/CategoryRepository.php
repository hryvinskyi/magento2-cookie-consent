<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryBatchException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleException;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Category as CategoryResource;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Category\CollectionFactory;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Model\AbstractModel;

/**
 * The categories in the category table, with their texts from the text table
 *
 * Nothing is kept in memory: every read goes to the tables. Reading any number of categories costs two queries,
 * one for the rows and one for all their texts.
 *
 * Before a write the rules are asked, with the stored row read again, whether the code is taken, the stores that
 * exist and the number of other active categories. Two saves of one new code can pass that check together; the
 * unique key then refuses the second, which is reported as the code being taken, not as a storage failure.
 *
 * Every write goes through the shared category write path, built here over this repository's own resource and
 * policy revision. A write that changes the set of active category codes raises the policy revision in the write's
 * own transaction: the category and the revision are stored together or not at all, so a raise that is refused
 * undoes the write. The rules say which writes do; a write the rules refuse raises nothing.
 *
 * Every committed save or delete announces a policy change for every store: names and descriptions are part of
 * what a store asks, so a write that raises nothing still changes the cached policies. The announcement only
 * records; the caches are cleaned once, when the change is flushed.
 */
class CategoryRepository implements CategoryRepositoryInterface
{
    /**
     * @var CategoryWriterInterface
     */
    private readonly CategoryWriterInterface $writer;

    /**
     * @param CategoryResource $resource
     * @param CollectionFactory $collectionFactory
     * @param CategoryRules $rules
     * @param StoreIdsInterface $storeIds
     * @param PolicyRevisionInterface $revision the revision the writes raise
     * @param CategoryWriterInterfaceFactory $writerFactory
     */
    public function __construct(
        private readonly CategoryResource $resource,
        private readonly CollectionFactory $collectionFactory,
        private readonly CategoryRules $rules,
        private readonly StoreIdsInterface $storeIds,
        PolicyRevisionInterface $revision,
        CategoryWriterInterfaceFactory $writerFactory
    ) {
        $this->writer = $writerFactory->create(['resource' => $resource, 'revision' => $revision]);
    }

    /**
     * @inheritDoc
     */
    public function save(CategoryInterface $category): CategoryInterface
    {
        $code = $category->getCode();
        if (!$category instanceof AbstractModel) {
            throw new CouldNotSaveException(
                __('The cookie category "%1" could not be saved: it was not created by the category factory.', $code)
            );
        }

        $id = $category->getId();
        $stored = $id === null ? null : $this->findOne(Category::ID, (string) $id);
        if ($id !== null && $stored === null) {
            throw new CouldNotSaveException(
                __('The cookie category "%1" could not be saved: it no longer exists.', $code)
            );
        }

        $this->rules->assertSavable(
            $category,
            $stored,
            $stored === null && $this->resource->hasCode($code),
            $this->storeIds->all(),
            $this->resource->countActive($id)
        );
        $cause = $this->rules->revisionCause($stored, $category);

        try {
            $this->writer->save(
                static fn (): array => ['categories' => [$category], 'cause' => $cause, 'detail' => $code]
            );
        } catch (CategoryBatchException $e) {
            throw new CategoryRuleException($e->getReason());
        }

        $saved = $category->getId() === null ? null : $this->findOne(Category::ID, (string) $category->getId());
        if ($saved === null) {
            throw new CouldNotSaveException(__('The cookie category "%1" could not be saved.', $code));
        }

        return $saved;
    }

    /**
     * @inheritDoc
     */
    public function getByCode(string $code): CategoryInterface
    {
        return $this->findOne(Category::CODE, $code)
            ?? throw new NoSuchEntityException(__('The cookie category "%1" does not exist.', $code));
    }

    /**
     * @inheritDoc
     */
    public function getList(): array
    {
        $collection = $this->collectionFactory->create();
        $collection->setOrder(Category::SORT_ORDER, 'ASC');
        $collection->setOrder(Category::CODE, 'ASC');

        return $this->withTexts($collection->getItems());
    }

    /**
     * @inheritDoc
     */
    public function deleteByCode(string $code): void
    {
        $category = $this->getByCode($code);
        $this->rules->assertDeletable($category);
        $this->writer->delete($category, $this->rules->revisionCause($category, null));
    }

    /**
     * The one category whose column has this value, with its texts
     *
     * @param string $field
     * @param string $value
     * @return CategoryInterface|null
     */
    private function findOne(string $field, string $value): ?CategoryInterface
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter($field, $value);
        $collection->setPageSize(1);

        return $this->withTexts($collection->getItems())[0] ?? null;
    }

    /**
     * The categories among the items, each with its texts, read in one query
     *
     * @param array<array-key,DataObject> $items
     * @return list<CategoryInterface>
     */
    private function withTexts(array $items): array
    {
        $categories = [];
        foreach ($items as $item) {
            $id = $item instanceof CategoryInterface ? $item->getId() : null;
            if ($item instanceof CategoryInterface && $id !== null) {
                $categories[$id] = $item;
            }
        }

        foreach ($this->resource->loadTexts(array_keys($categories)) as $text) {
            ($categories[$text['category_id']] ?? null)?->setText(
                $text['store_id'],
                $text['name'],
                $text['description']
            );
        }
        foreach ($categories as $category) {
            if ($category instanceof AbstractModel) {
                $category->setHasDataChanges(false);
            }
        }

        return array_values($categories);
    }
}
