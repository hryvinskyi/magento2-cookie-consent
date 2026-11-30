<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Optional;

/**
 * What a library part prints as its slice of the runtime's settings
 *
 * The slice reaches a page the page cache shares between visitors: it is a function of the store alone and plain
 * JSON data, nothing about a visitor or a request.
 */
interface LibrarySliceInterface
{
    /**
     * The slice of the store
     *
     * @param int $storeId
     * @return array<array-key, mixed>
     * @throws \Throwable the slice cannot be built; the library, and every part that needs it, stays off the page
     */
    public function forStore(int $storeId): array;
}
