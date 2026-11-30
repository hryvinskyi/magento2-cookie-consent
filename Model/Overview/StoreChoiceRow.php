<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview;

use Hryvinskyi\CookieConsent\Api\Data\ChoiceSplitInterface;
use Hryvinskyi\CookieConsent\Api\Data\StoreChoiceRowInterface;

/**
 * A store view's row of the choices table, refused for a store id below 1
 */
class StoreChoiceRow implements StoreChoiceRowInterface
{
    /**
     * @param int $storeId
     * @param ChoiceSplitInterface $split
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly int $storeId,
        private readonly ChoiceSplitInterface $split
    ) {
        if ($storeId < 1) {
            throw new \InvalidArgumentException('A storefront store view has an id of 1 or more.');
        }
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getSplit(): ChoiceSplitInterface
    {
        return $this->split;
    }
}
