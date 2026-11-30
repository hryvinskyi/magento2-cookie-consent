<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Category\Fake;

use Hryvinskyi\CookieConsent\Api\CategoryBatchSaveInterface;
use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Categories held in memory that record every save, batch and delete, and hand out copies so a test sees only what
 * was stored
 */
class EditableCategoriesFake implements CategoryRepositoryInterface, CategoryBatchSaveInterface
{
    /**
     * @var array<string, CategoryInterface>
     */
    private array $categories = [];

    /**
     * @var list<CategoryInterface> each category saved one at a time, as it was saved
     */
    public array $saved = [];

    /**
     * @var list<list<string>> the codes of each batch, in the order given
     */
    public array $batches = [];

    /**
     * @var list<string>
     */
    public array $deleted = [];

    /**
     * @param list<CategoryInterface> $categories
     */
    public function __construct(array $categories)
    {
        foreach ($categories as $category) {
            $this->categories[$category->getCode()] = clone $category;
        }
    }

    public function save(CategoryInterface $category): CategoryInterface
    {
        $this->saved[] = clone $category;
        $this->categories[$category->getCode()] = clone $category;

        return clone $category;
    }

    public function saveAll(array $categories): array
    {
        $this->batches[] = array_map(
            static fn (CategoryInterface $category): string => $category->getCode(),
            $categories
        );
        foreach ($categories as $category) {
            $this->categories[$category->getCode()] = clone $category;
        }

        return $this->getList();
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
        if (!isset($this->categories[$code])) {
            throw new NoSuchEntityException();
        }
        $this->deleted[] = $code;
        unset($this->categories[$code]);
    }
}
