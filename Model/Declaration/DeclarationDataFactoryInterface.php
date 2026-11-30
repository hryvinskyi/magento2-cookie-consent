<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;

/**
 * Creates declarations
 */
interface DeclarationDataFactoryInterface
{
    /**
     * A declaration of these categories
     *
     * @param list<DeclarationCategoryInterface> $categories in display order
     * @return DeclarationDataInterface
     * @throws InvalidPolicyException two categories share a code
     */
    public function create(array $categories): DeclarationDataInterface;
}
