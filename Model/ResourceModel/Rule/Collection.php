<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel\Rule;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Rule as RuleResource;
use Hryvinskyi\CookieConsent\Model\Rule\BlockingRule;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * The stored blocking rules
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
        $this->_init(BlockingRule::class, RuleResource::class);
    }
}
