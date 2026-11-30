<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\Data\CategoryEditorRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\CategoryTextInterface;

/**
 * Creates one category as the declaration editor lists it
 */
interface CategoryEditorRowFactoryInterface
{
    /**
     * One listed category
     *
     * @param string $code
     * @param bool $essential
     * @param bool $offered
     * @param int $sortOrder
     * @param string $namePhrase
     * @param string $descriptionPhrase
     * @param bool $ownText whether the scope shows the category in its own language
     * @param string $fallbackName what the scope shows where its own name is empty
     * @param string $fallbackDescription what the scope shows where its own description is empty
     * @param int $trackerCount
     * @param int $ruleCount
     * @param CategoryTextInterface|null $defaultText
     * @param CategoryTextInterface|null $storeText
     * @return CategoryEditorRowInterface
     * @throws \InvalidArgumentException a count below zero
     */
    public function create(
        string $code,
        bool $essential,
        bool $offered,
        int $sortOrder,
        string $namePhrase,
        string $descriptionPhrase,
        bool $ownText,
        string $fallbackName,
        string $fallbackDescription,
        int $trackerCount,
        int $ruleCount,
        ?CategoryTextInterface $defaultText = null,
        ?CategoryTextInterface $storeText = null
    ): CategoryEditorRowInterface;
}
