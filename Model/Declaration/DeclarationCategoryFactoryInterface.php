<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;

/**
 * Creates the categories of a declaration
 */
interface DeclarationCategoryFactoryInterface
{
    /**
     * A category of a declaration with its trackers
     *
     * @param string $code in the category-code grammar
     * @param bool $essential
     * @param string $name
     * @param string $description
     * @param list<DeclarationTrackerInterface> $trackers in display order
     * @return DeclarationCategoryInterface
     * @throws InvalidPolicyException the code is outside the grammar
     */
    public function create(
        string $code,
        bool $essential,
        string $name,
        string $description,
        array $trackers
    ): DeclarationCategoryInterface;
}
