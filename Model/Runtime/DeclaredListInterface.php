<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Model\Runtime\Optional\LibrarySliceInterface;

/**
 * What the storefront's script needs to know of the store's declaration, and nothing more
 *
 * Every declared tracker of a kind a script can see — a cookie, a local storage key, a session storage key — as
 * `[pattern, kind, category code]`, in the order the trackers were stored: the `pattern` library's slice, which the
 * runtime turns into the one matcher every part that asks which tracker a name belongs to shares. No provider, no
 * text, no id: it is printed into every page.
 *
 * Essential trackers are listed too: a more specific essential tracker must be able to claim a name from a broader
 * pattern of another category. A tracker whose category the store's policy does not hold is listed as well; the
 * browser treats its category as not allowed, which is the truth.
 */
interface DeclaredListInterface extends LibrarySliceInterface
{
    /**
     * The declared list of the store
     *
     * @param int $storeId
     * @return list<array{string, string, string}>
     */
    public function forStore(int $storeId): array;
}
