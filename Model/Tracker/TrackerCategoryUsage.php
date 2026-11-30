<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\CategoryUsageInterface;

/**
 * The trackers' item of the category usage pool: a category any tracker names is not deleted
 */
class TrackerCategoryUsage implements CategoryUsageInterface
{
    /**
     * @param TrackerCategoryRowsInterface $rows
     */
    public function __construct(private readonly TrackerCategoryRowsInterface $rows)
    {
    }

    /**
     * @inheritDoc
     */
    public function isUsed(string $categoryCode): bool
    {
        return $this->rows->namesCategory($categoryCode);
    }
}
