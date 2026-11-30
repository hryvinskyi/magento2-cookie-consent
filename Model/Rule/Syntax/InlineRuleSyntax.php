<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Syntax;

use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;

/**
 * Patterns of an inline script: a literal fragment its text contains
 *
 * Four to 256 printable ASCII characters, space included, kept as written. Refused, in this order: an empty value,
 * a character outside that alphabet, fewer than four characters, more than 256. A text matches when its first
 * 200 000 bytes contain the fragment, case-sensitively.
 */
class InlineRuleSyntax implements RuleSyntaxInterface
{
    private const MIN_LENGTH = 4;
    private const MAX_LENGTH = 256;
    private const SEARCHED_BYTES = 200000;

    /** Printable ASCII, space included */
    private const ALPHABET = '/\A[\x20-\x7E]*\z/';

    /**
     * @inheritDoc
     */
    public function normalize(string $value): string
    {
        if ($value === '') {
            throw new InvalidPatternException(InvalidPatternReason::Empty);
        }
        if (preg_match(self::ALPHABET, $value) !== 1) {
            throw new InvalidPatternException(InvalidPatternReason::Character);
        }
        if (strlen($value) < self::MIN_LENGTH) {
            throw new InvalidPatternException(InvalidPatternReason::TooShort);
        }
        if (strlen($value) > self::MAX_LENGTH) {
            throw new InvalidPatternException(InvalidPatternReason::TooLong);
        }

        return $value;
    }

    /**
     * @inheritDoc
     */
    public function matches(string $pattern, string $subject): bool
    {
        $searched = strlen($subject) > self::SEARCHED_BYTES ? substr($subject, 0, self::SEARCHED_BYTES) : $subject;

        return $pattern !== '' && str_contains($searched, $pattern);
    }

    /**
     * The longer fragment first
     *
     * @param string $first
     * @param string $second
     * @return int negative when the first pattern takes precedence, zero when neither does
     */
    public function compare(string $first, string $second): int
    {
        return strlen($second) <=> strlen($first);
    }
}
