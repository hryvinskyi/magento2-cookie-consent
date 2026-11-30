<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * One category a policy asks the visitor about
 *
 * The code is in the category-code grammar; it and the essential flag never change for a category.
 *
 * @api
 */
interface PolicyCategoryInterface
{
    /**
     * The stable code consent is keyed by
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Whether the category is always granted and cannot be refused
     *
     * @return bool
     */
    public function isEssential(): bool;

    /**
     * The name shown to the visitor
     *
     * @return string
     */
    public function getName(): string;

    /**
     * The description shown to the visitor
     *
     * @return string
     */
    public function getDescription(): string;
}
