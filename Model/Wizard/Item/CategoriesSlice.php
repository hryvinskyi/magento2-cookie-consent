<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryInterface;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerCountsInterface;

/**
 * The categories item's slice of the wizard's state: every category as stored, and the current revision
 *
 * Each category carries its code, whether it is the essential one, whether it is offered, its position, how many
 * trackers are declared for it, the texts a merchant typed (a list of `{"store", "name", "description"}`, store 0
 * being the default text) and what visitors read where no text is typed (`shown`, keyed by scope id). Store-keyed
 * texts travel as a list so the JSON shape does not depend on which stores have one.
 *
 * @phpstan-type CategoryText array{store: int, name: string, description: string}
 * @phpstan-type ShownText array{name: string, description: string}
 * @phpstan-type CategoryRow array{
 *     code: string,
 *     essential: bool,
 *     active: bool,
 *     sortOrder: int,
 *     trackers: int,
 *     texts: list<CategoryText>,
 *     shown: array<string, ShownText>
 * }
 * @phpstan-type Slice array{categories: list<CategoryRow>, revision: int}
 */
class CategoriesSlice
{
    /**
     * @param CategoryRepositoryInterface $categoryRepository
     * @param TrackerCountsInterface $trackerCounts
     * @param CategoryShownTexts $shownTexts
     * @param PolicyRevisionInterface $policyRevision
     */
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly TrackerCountsInterface $trackerCounts,
        private readonly CategoryShownTexts $shownTexts,
        private readonly PolicyRevisionInterface $policyRevision
    ) {
    }

    /**
     * The slice as stored now
     *
     * @return Slice
     */
    public function state(): array
    {
        $categories = $this->categoryRepository->getList();
        $trackers = $this->trackerCounts->countByCategory();
        $shown = $this->shownTexts->forCategories($categories);

        $rows = [];
        foreach ($categories as $category) {
            $rows[] = $this->row($category, $trackers, $shown[$category->getCode()] ?? []);
        }

        return ['categories' => $rows, 'revision' => $this->policyRevision->current()];
    }

    /**
     * One category's row
     *
     * @param CategoryInterface $category
     * @param array<string,int> $trackers
     * @param array<string,ShownText> $shown
     * @return CategoryRow
     */
    private function row(CategoryInterface $category, array $trackers, array $shown): array
    {
        $texts = [];
        foreach ($category->getTexts() as $text) {
            $texts[] = [
                'store' => $text->getStoreId(),
                'name' => $text->getName(),
                'description' => $text->getDescription(),
            ];
        }

        return [
            'code' => $category->getCode(),
            'essential' => $category->isEssential(),
            'active' => $category->isActive(),
            'sortOrder' => $category->getSortOrder(),
            'trackers' => $trackers[$category->getCode()] ?? 0,
            'texts' => $texts,
            'shown' => $shown,
        ];
    }
}
