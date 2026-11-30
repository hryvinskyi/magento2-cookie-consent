<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

use Hryvinskyi\CookieConsent\Api\CategoryRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\TextCoverageSourceInterface;

/**
 * Counts the category names and descriptions a store view shows in another language
 *
 * Only the active categories count: an inactive one is offered to no visitor. Name and description are two texts,
 * each read as the store view's text, else the default text, else the translated phrase.
 */
class CategoryCoverageSource implements TextCoverageSourceInterface
{
    public const CODE = 'categories';

    private const DEFAULT_STORE_ID = 0;

    /**
     * @param CategoryRepositoryInterface $categories
     * @param OwnTexts $ownTexts
     */
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly OwnTexts $ownTexts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function code(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function missing(int $storeId): int
    {
        $fields = [];
        foreach ($this->categories->getList() as $category) {
            if (!$category->isActive()) {
                continue;
            }
            $store = $category->getText($storeId);
            $default = $category->getText(self::DEFAULT_STORE_ID);
            $fields[] = [
                'store' => $store?->getName() ?? '',
                'default' => $default?->getName() ?? '',
                'phrase' => $category->getNamePhrase(),
            ];
            $fields[] = [
                'store' => $store?->getDescription() ?? '',
                'default' => $default?->getDescription() ?? '',
                'phrase' => $category->getDescriptionPhrase(),
            ];
        }

        return $this->ownTexts->fallingBack($storeId, $fields);
    }
}
