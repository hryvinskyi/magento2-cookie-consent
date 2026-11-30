<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How the visitors of one store view chose over the period
 *
 * @api
 */
interface StoreChoiceRowInterface
{
    /**
     * The store view
     *
     * @return int
     */
    public function getStoreId(): int;

    /**
     * The store view's split, on the basis of the whole overview
     *
     * @return ChoiceSplitInterface
     */
    public function getSplit(): ChoiceSplitInterface;
}
