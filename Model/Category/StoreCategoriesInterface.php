<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Category;

use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;
use Hryvinskyi\CookieConsent\Model\Text\StoreEnvironmentException;

/**
 * The categories as a visitor of one store reads them
 */
interface StoreCategoriesInterface
{
    /**
     * The active categories in display order, worded for a visitor of the store
     *
     * Each field is the store's text, else the default text, else the category's phrase as that store's
     * storefront translates it; an empty field counts as not set.
     *
     * @param int $storeId
     * @return list<PolicyCategoryInterface>
     * @throws StoreEnvironmentException the store's wording could not be read
     * @throws InvalidPolicyException a stored code is outside the grammar
     */
    public function forStore(int $storeId): array;
}
