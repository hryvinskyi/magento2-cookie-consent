<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\Data\CategoryTextInterface;

/**
 * A category's text for one store view, kept as it was given
 *
 * The category trims the fields before it creates one; the category rules judge the content when it is saved.
 */
class CategoryText implements CategoryTextInterface
{
    /**
     * @param int $storeId
     * @param string $name
     * @param string $description
     */
    public function __construct(
        private readonly int $storeId,
        private readonly string $name,
        private readonly string $description
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function getDescription(): string
    {
        return $this->description;
    }
}
