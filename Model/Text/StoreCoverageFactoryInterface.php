<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text;

use Hryvinskyi\CookieConsent\Api\Data\StoreCoverageInterface;

/**
 * Creates the count of one store view's texts in another language
 */
interface StoreCoverageFactoryInterface
{
    /**
     * The count of one store view
     *
     * @param int $storeId
     * @param string $locale
     * @param array<string,int> $missingByPart
     * @return StoreCoverageInterface
     * @throws \InvalidArgumentException a negative count
     */
    public function create(int $storeId, string $locale, array $missingByPart): StoreCoverageInterface;
}
