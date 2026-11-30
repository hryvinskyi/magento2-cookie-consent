<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;

/**
 * Builds a store's declaration from its sources, every time it is asked, without any cache
 *
 * The sources: the store's active categories as its policy words them, and every stored tracker with its texts.
 * What proves a policy (its snapshot) reads this, never a cache.
 */
interface DeclarationBuilderInterface
{
    /**
     * The declaration of a storefront store as its sources say it now
     *
     * @param int $storeId
     * @return DeclarationDataInterface
     * @throws PolicyUnavailableException
     */
    public function build(int $storeId): DeclarationDataInterface;
}
