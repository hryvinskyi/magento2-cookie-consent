<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category\Factory;

use Hryvinskyi\CookieConsent\Api\CategoryFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Category\Category;

/**
 * Delegates to the generated factory of the category contract
 *
 * The category is created with its row's data — never essential, no phrases — and is then handed its default
 * text, the one thing a merchant's own category is worded by.
 */
class CategoryFactoryAdapter implements CategoryFactoryInterface
{
    private const DEFAULT_STORE_ID = 0;

    /**
     * @param CategoryInterfaceFactory $generated
     */
    public function __construct(private readonly CategoryInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $code,
        string $name,
        string $description,
        int $sortOrder = 0,
        bool $active = true
    ): CategoryInterface {
        return $this->generated->create([
            'data' => [
                Category::CODE => $code,
                Category::IS_ESSENTIAL => 0,
                Category::IS_ACTIVE => (int) $active,
                Category::SORT_ORDER => $sortOrder,
                Category::NAME_PHRASE => null,
                Category::DESCRIPTION_PHRASE => null,
            ],
        ])->setText(self::DEFAULT_STORE_ID, $name, $description);
    }
}
