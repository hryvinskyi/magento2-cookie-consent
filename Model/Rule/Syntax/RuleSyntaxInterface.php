<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Syntax;

use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;

/**
 * The grammar, the matching and the precedence of the patterns of one kind of rule target
 */
interface RuleSyntaxInterface
{
    /**
     * The pattern as stored, or a refusal
     *
     * @param string $value
     * @return string
     * @throws InvalidPatternException
     */
    public function normalize(string $value): string;

    /**
     * Whether the subject matches a pattern this syntax normalized
     *
     * @param string $pattern
     * @param string $subject
     * @return bool
     */
    public function matches(string $pattern, string $subject): bool;

    /**
     * Negative when the first pattern takes precedence over the second, zero when neither does
     *
     * @param string $first
     * @param string $second
     * @return int
     */
    public function compare(string $first, string $second): int;
}
