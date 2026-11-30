<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Gate;

/**
 * The rule that tells whether a page is one of a store's pages on which nothing is held back
 *
 * The store lists paths relative to its base address; they are joined to the path of that address once, and a page
 * is compared with the joined paths by the path of its own address, exactly as the browser shows it. The storefront
 * runtime compares the same joined paths by the same rule.
 */
interface SkipPathMatcherInterface
{
    /**
     * The store's lines as absolute paths: each line joined to the path of the store's base address, in order
     *
     * @param string $basePath the path of the store's base address, such as `/` or `/shop/de/`
     * @param list<string> $lines paths relative to the store's base address, each starting with `/`
     * @return list<string>
     */
    public function join(string $basePath, array $lines): array;

    /**
     * Whether the page's path equals one of the joined paths or lies under one
     *
     * A trailing slash on either side is ignored; letters are compared case-sensitively and nothing is decoded.
     *
     * @param string $path the path of the page's address, without its query
     * @param list<string> $paths joined paths
     * @return bool
     */
    public function matches(string $path, array $paths): bool;
}
