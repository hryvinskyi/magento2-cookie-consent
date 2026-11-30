<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * The name pattern of a declared tracker
 *
 * One to 128 characters, each printable ASCII (`!` to `~`) except `;`, `=` and `,`. `*` is the wildcard and stands
 * for one or more characters of the same alphabet; at most three, never two in a row. Matching is case-sensitive
 * and anchored at both ends, and a name holding a character outside the alphabet matches nothing. The storefront
 * script matches the same way; the shared pattern vectors pin both.
 *
 * @api
 */
interface TrackerPatternInterface
{
    /**
     * The pattern as declared
     *
     * @return string
     */
    public function getValue(): string;

    /**
     * Whether the pattern holds no wildcard
     *
     * @return bool
     */
    public function isExact(): bool;

    /**
     * What precedes the first wildcard; the whole pattern when it is exact
     *
     * @return string
     */
    public function getLiteralPrefix(): string;

    /**
     * How many characters of the pattern are not wildcards
     *
     * @return int
     */
    public function getLiteralLength(): int;

    /**
     * Whether the name matches the pattern
     *
     * @param string $name
     * @return bool
     */
    public function matches(string $name): bool;
}
