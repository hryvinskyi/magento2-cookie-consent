<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Gate;

/**
 * A store's pages on which nothing is held back, as absolute paths a page's own path is compared with
 */
interface StoreSkipPathsInterface
{
    /**
     * The store's never-block lines joined to the path of its base address, in the order they were listed
     *
     * @param int $storeId
     * @return list<string> empty when the store lists none
     * @throws \LogicException the store cannot be resolved
     */
    public function forStore(int $storeId): array;
}
