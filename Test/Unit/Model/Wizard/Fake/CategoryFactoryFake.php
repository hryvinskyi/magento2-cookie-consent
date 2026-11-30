<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Api\CategoryFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;

/**
 * Creates a merchant's own category in memory, with its default text when one is given
 */
class CategoryFactoryFake implements CategoryFactoryInterface
{
    public function create(
        string $code,
        string $name,
        string $description,
        int $sortOrder = 0,
        bool $active = true
    ): CategoryInterface {
        $category = new CategoryFake($code, false, $active, $sortOrder);
        if ($name !== '' || $description !== '') {
            $category->setText(0, $name, $description);
        }

        return $category;
    }
}
