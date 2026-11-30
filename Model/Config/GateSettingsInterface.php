<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * Whether scripts and embeds are held back on a store, and on which pages never, read for one store
 *
 * A value can reach the configuration without passing the settings form (a deployment file, the command line), so
 * the list of pages is checked again on every read: a line that is not a page path is dropped.
 */
interface GateSettingsInterface
{
    /**
     * Whether scripts and embedded frames a blocking rule names are held back on the store at all
     *
     * @param int $storeId
     * @return bool
     */
    public function holdsBack(int $storeId): bool;

    /**
     * The page paths on which nothing is held back, distinct, in the order they were listed
     *
     * Each starts with `/` and holds no query, fragment, whitespace or control character; at most 50.
     *
     * @param int $storeId
     * @return list<string>
     */
    public function skipPaths(int $storeId): array;
}
