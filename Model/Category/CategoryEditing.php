<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\CategoryBatchSaveInterface;
use Hryvinskyi\CookieConsent\Api\CategoryEditingInterface;
use Hryvinskyi\CookieConsent\Api\CategoryFactoryInterface;
use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryInUseException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryOrderException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryOrderReason;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\CategoryRuleReason;
use Hryvinskyi\CookieConsent\Model\Rule\RuleCountsInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerCountsInterface;

/**
 * The declaration editor's changes to the categories, each one write of the repository or one batch save
 *
 * The repository's rules decide what may be stored and which writes raise the policy revision; this class adds only
 * what the editor itself promises: a new category's code comes from its name, it is offered and placed last; a field
 * of the default texts typed exactly as its source phrase stays the phrase, so the storefronts keep translating it;
 * a new order names every category once, the essential one first, and is stored whole; a delete is refused while
 * trackers or rules name the category, with how many of each.
 */
class CategoryEditing implements CategoryEditingInterface
{
    private const DEFAULT_STORE_ID = 0;

    /** The gap between two neighbours' sort orders, so a category placed by hand fits between them */
    private const ORDER_STEP = 10;

    /**
     * @param CategoryRepositoryInterface $categoryRepository
     * @param CategoryFactoryInterface $categoryFactory
     * @param CategoryBatchSaveInterface $batchSave
     * @param CodeFromName $codeFromName
     * @param TrackerCountsInterface $trackerCounts
     * @param RuleCountsInterface $ruleCounts
     */
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly CategoryFactoryInterface $categoryFactory,
        private readonly CategoryBatchSaveInterface $batchSave,
        private readonly CodeFromName $codeFromName,
        private readonly TrackerCountsInterface $trackerCounts,
        private readonly RuleCountsInterface $ruleCounts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function add(string $name, string $description): CategoryInterface
    {
        $name = trim($name);
        if ($name === '') {
            throw new CategoryRuleException(CategoryRuleReason::NameRequired);
        }

        $taken = [];
        $last = -self::ORDER_STEP;
        foreach ($this->categoryRepository->getList() as $category) {
            $taken[] = $category->getCode();
            $last = max($last, $category->getSortOrder());
        }

        return $this->categoryRepository->save($this->categoryFactory->create(
            $this->codeFromName->derive($name, $taken),
            $name,
            trim($description),
            min($last + self::ORDER_STEP, CategoryRules::MAX_SORT_ORDER),
            true
        ));
    }

    /**
     * @inheritDoc
     */
    public function setTexts(string $code, int $storeId, string $name, string $description): CategoryInterface
    {
        $category = $this->categoryRepository->getByCode($code);
        $name = trim($name);
        $description = trim($description);
        if ($storeId === self::DEFAULT_STORE_ID) {
            if ($name === '') {
                throw new CategoryRuleException(CategoryRuleReason::NameRequired);
            }
            $name = $name === $category->getNamePhrase() ? '' : $name;
            $description = $description === $category->getDescriptionPhrase() ? '' : $description;
        }

        if ($name === '' && $description === '') {
            $category->removeText($storeId);
        } else {
            $category->setText($storeId, $name, $description);
        }

        return $this->categoryRepository->save($category);
    }

    /**
     * @inheritDoc
     */
    public function setOffered(string $code, bool $offered): CategoryInterface
    {
        $category = $this->categoryRepository->getByCode($code);
        if ($category->isEssential()) {
            throw new CategoryRuleException(CategoryRuleReason::EssentialInactive);
        }
        if ($category->isActive() === $offered) {
            return $category;
        }

        return $this->categoryRepository->save($category->setActive($offered));
    }

    /**
     * @inheritDoc
     */
    public function reorder(array $codes): array
    {
        $stored = [];
        foreach ($this->categoryRepository->getList() as $category) {
            $stored[$category->getCode()] = $category;
        }
        $this->assertOrder($codes, $stored);

        $changed = [];
        foreach ($codes as $index => $code) {
            $category = $stored[$code] ?? throw new CategoryOrderException(CategoryOrderReason::Unknown);
            if ($category->getSortOrder() !== $index * self::ORDER_STEP) {
                $changed[] = $category->setSortOrder($index * self::ORDER_STEP);
            }
        }

        return $changed === [] ? array_values($stored) : $this->batchSave->saveAll($changed);
    }

    /**
     * @inheritDoc
     */
    public function delete(string $code): void
    {
        $category = $this->categoryRepository->getByCode($code);
        if ($category->isEssential()) {
            throw new CategoryRuleException(CategoryRuleReason::EssentialDeleted);
        }
        $trackers = $this->trackerCounts->countByCategory()[$code] ?? 0;
        $rules = $this->ruleCounts->countByCategory()[$code] ?? 0;
        if ($trackers > 0 || $rules > 0) {
            throw new CategoryInUseException($trackers, $rules);
        }

        $this->categoryRepository->deleteByCode($code);
    }

    /**
     * Refuse an order that does not name every stored category once with the essential one first
     *
     * @param list<string> $codes
     * @param array<string,CategoryInterface> $stored the stored categories, keyed by code
     * @return void
     * @throws CategoryOrderException
     */
    private function assertOrder(array $codes, array $stored): void
    {
        if (count(array_unique($codes)) !== count($codes)) {
            throw new CategoryOrderException(CategoryOrderReason::Duplicate);
        }
        if (array_diff($codes, array_keys($stored)) !== []) {
            throw new CategoryOrderException(CategoryOrderReason::Unknown);
        }
        if (count($codes) !== count($stored)) {
            throw new CategoryOrderException(CategoryOrderReason::Missing);
        }
        foreach ($stored as $code => $category) {
            if ($category->isEssential() && ($codes[0] ?? null) !== $code) {
                throw new CategoryOrderException(CategoryOrderReason::EssentialNotFirst);
            }
        }
    }
}
