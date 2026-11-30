<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Category\CollectionFactory;

/**
 * Reads the category table with SELECT … FOR UPDATE on the module's connection
 *
 * The whole table is read, so the lock also covers the gaps between rows: a new category cannot be inserted until
 * the transaction ends.
 */
class CategoryLock implements CategoryLockInterface
{
    /**
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(private readonly CollectionFactory $collectionFactory)
    {
    }

    /**
     * @inheritDoc
     */
    public function lockStored(): array
    {
        $collection = $this->collectionFactory->create();
        $collection->getSelect()->forUpdate(true);

        $categories = [];
        foreach ($collection->getItems() as $item) {
            if ($item instanceof CategoryInterface) {
                $categories[] = $item;
            }
        }

        return $categories;
    }
}
