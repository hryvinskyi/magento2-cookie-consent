<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category\Factory;

use Hryvinskyi\CookieConsent\Api\Data\CategoryTextInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryTextInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Category\CategoryTextFactoryInterface;

/**
 * Delegates to the generated factory of the category text contract
 */
class CategoryTextFactoryAdapter implements CategoryTextFactoryInterface
{
    /**
     * @param CategoryTextInterfaceFactory $generated
     */
    public function __construct(private readonly CategoryTextInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(int $storeId, string $name, string $description): CategoryTextInterface
    {
        return $this->generated->create([
            'storeId' => $storeId,
            'name' => $name,
            'description' => $description,
        ]);
    }
}
