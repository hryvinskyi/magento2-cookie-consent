<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Categories kept in memory and handed out as copies, as a repository reads them again from storage: a change to a
 * category read from here reaches the store only through store()
 */
class StoredCategoriesFake implements CategoryRepositoryInterface
{
    /**
     * @var array<string, CategoryInterface>
     */
    private array $categories = [];

    /**
     * @param list<CategoryInterface> $categories
     */
    public function __construct(array $categories)
    {
        $this->store($categories);
    }

    /**
     * Keep copies of the categories, each replacing the one of its code
     *
     * @param list<CategoryInterface> $categories
     */
    public function store(array $categories): void
    {
        foreach ($categories as $category) {
            $this->categories[$category->getCode()] = clone $category;
        }
    }

    public function save(CategoryInterface $category): CategoryInterface
    {
        throw new \LogicException('The wizard saves categories in a batch.');
    }

    public function getByCode(string $code): CategoryInterface
    {
        if (!isset($this->categories[$code])) {
            throw new NoSuchEntityException();
        }

        return clone $this->categories[$code];
    }

    public function getList(): array
    {
        $list = array_map(
            static fn (CategoryInterface $category): CategoryInterface => clone $category,
            array_values($this->categories)
        );
        usort(
            $list,
            static fn (CategoryInterface $a, CategoryInterface $b): int =>
                [$a->getSortOrder(), $a->getCode()] <=> [$b->getSortOrder(), $b->getCode()]
        );

        return $list;
    }

    public function deleteByCode(string $code): void
    {
        throw new \LogicException('The wizard deletes no category.');
    }
}
