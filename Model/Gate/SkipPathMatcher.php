<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Gate;

/**
 * Joins a store's never-block lines to its base path and compares a page's path with them
 *
 * `/checkout` covers `/checkout`, `/checkout/` and `/checkout/onepage/success`, never `/checkoutx`; the line `/`
 * covers every page of the store. The comparison is on the raw text of both paths, so an encoded character matches
 * only the same encoding.
 */
class SkipPathMatcher implements SkipPathMatcherInterface
{
    private const SLASH = '/';

    /**
     * @inheritDoc
     */
    public function join(string $basePath, array $lines): array
    {
        $base = rtrim($basePath, self::SLASH);

        return array_map(static fn (string $line): string => $base . $line, $lines);
    }

    /**
     * @inheritDoc
     */
    public function matches(string $path, array $paths): bool
    {
        $page = rtrim($path, self::SLASH);
        foreach ($paths as $joined) {
            $skipped = rtrim($joined, self::SLASH);
            if ($page === $skipped || str_starts_with($page, $skipped . self::SLASH)) {
                return true;
            }
        }

        return false;
    }
}
