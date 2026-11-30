<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Fixture;

use Hryvinskyi\CookieConsent\Model\ResourceModel\Category;

/**
 * The category resource as it answers when another save of the same code commits between the check and the insert
 */
class CodeBlindCategoryResource extends Category
{
    /**
     * @inheritDoc
     */
    public function hasCode(string $code): bool
    {
        return false;
    }
}
