<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Lists the categories it was given, in the order given; writes are not part of what the reader needs
 */
class CategoryRepositoryFake implements CategoryRepositoryInterface
{
    /**
     * @param list<CategoryInterface> $categories
     */
    public function __construct(private readonly array $categories)
    {
    }

    public function save(CategoryInterface $category): CategoryInterface
    {
        throw new \LogicException('The fake repository stores nothing.');
    }

    public function getByCode(string $code): CategoryInterface
    {
        foreach ($this->categories as $category) {
            if ($category->getCode() === $code) {
                return $category;
            }
        }

        throw new NoSuchEntityException();
    }

    public function getList(): array
    {
        return $this->categories;
    }

    public function deleteByCode(string $code): void
    {
        throw new \LogicException('The fake repository stores nothing.');
    }
}
