<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Optional;

/**
 * The slice of a library that has no settings of its own: empty, and an empty slice is not printed
 */
class EmptySlice implements LibrarySliceInterface
{
    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): array
    {
        return [];
    }
}
