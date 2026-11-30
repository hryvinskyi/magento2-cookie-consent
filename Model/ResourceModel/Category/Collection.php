<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel\Category;

use Hryvinskyi\CookieConsent\Model\Category\Category;
use Hryvinskyi\CookieConsent\Model\ResourceModel\Category as CategoryResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * The stored categories, without their texts
 */
class Collection extends AbstractCollection
{
    /**
     * Bind the collection to its model and resource
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(Category::class, CategoryResource::class);
    }
}
