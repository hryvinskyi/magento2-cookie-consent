<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * The storefront's consent runtime for a store: one minified classic script, the same for every visitor
 *
 * The active parts of the store, in pool order, then the composition root, inside one closure that holds
 * `var parts = {}`. When any piece of it cannot be read — a part file or the composition root missing or empty, a
 * required part missing from the active set — the whole script is unavailable: a runtime with a hole in it would
 * run half a consent system, so nothing of it is printed instead.
 *
 * @api
 */
interface RuntimeScriptInterface
{
    /**
     * The script of the store; an empty string when it is unavailable, which has been logged
     *
     * @param int $storeId
     * @return string
     */
    public function forStore(int $storeId): string;
}
