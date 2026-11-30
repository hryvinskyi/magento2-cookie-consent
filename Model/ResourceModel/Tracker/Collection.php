<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Tracker as TrackerResource;
use Hryvinskyi\CookieConsent\Model\Tracker\Tracker;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * The stored trackers, without their texts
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
        $this->_init(Tracker::class, TrackerResource::class);
    }
}
