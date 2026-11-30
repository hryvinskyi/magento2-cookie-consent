<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\TrackerPatternInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;

/**
 * A tracker pattern that cannot be built broken, matched by splitting it on the wildcard
 *
 * Refused, in this order: an empty value, a character outside the alphabet, more than 128 characters, more than
 * three wildcards or two in a row. No regular expression is built from the pattern: the name must start with the
 * first piece and end with the last, each piece in between is searched leftmost after at least one character, and
 * every wildcard covers at least one character.
 */
class TrackerPattern implements TrackerPatternInterface
{
    private const MAX_LENGTH = 128;
    private const MAX_WILDCARDS = 3;
    private const WILDCARD = '*';

    /** Printable ASCII without `;` (0x3B), `,` (0x2C) and `=` (0x3D); the empty string passes */
    private const ALPHABET = '/\A[\x21-\x2B\x2D-\x3A\x3C\x3E-\x7E]*\z/';

    /**
     * The literal pieces between the wildcards; one piece when the pattern is exact
     *
     * @var non-empty-list<string>
     */
    private readonly array $pieces;

    /**
     * @param string $value
     * @throws InvalidPatternException
     */
    public function __construct(private readonly string $value)
    {
        if ($value === '') {
            throw new InvalidPatternException(InvalidPatternReason::Empty);
        }
        if (preg_match(self::ALPHABET, $value) !== 1) {
            throw new InvalidPatternException(InvalidPatternReason::Character);
        }
        if (strlen($value) > self::MAX_LENGTH) {
            throw new InvalidPatternException(InvalidPatternReason::TooLong);
        }

        $pieces = explode(self::WILDCARD, $value);
        if (count($pieces) - 1 > self::MAX_WILDCARDS || str_contains($value, self::WILDCARD . self::WILDCARD)) {
            throw new InvalidPatternException(InvalidPatternReason::Wildcards);
        }

        $this->pieces = $pieces;
    }

    /**
     * @inheritDoc
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    public function isExact(): bool
    {
        return count($this->pieces) === 1;
    }

    /**
     * @inheritDoc
     */
    public function getLiteralPrefix(): string
    {
        return $this->pieces[0];
    }

    /**
     * @inheritDoc
     */
    public function getLiteralLength(): int
    {
        return strlen($this->value) - (count($this->pieces) - 1);
    }

    /**
     * @inheritDoc
     */
    public function matches(string $name): bool
    {
        if ($this->isExact()) {
            return $name === $this->value;
        }
        if (preg_match(self::ALPHABET, $name) !== 1) {
            return false;
        }

        $last = count($this->pieces) - 1;
        $head = $this->pieces[0];
        $tail = $this->pieces[$last];
        if (!str_starts_with($name, $head) || !str_ends_with($name, $tail)) {
            return false;
        }

        $length = strlen($name);
        $position = strlen($head);
        for ($index = 1; $index < $last; $index++) {
            $piece = $this->pieces[$index];
            if ($position + 1 >= $length) {
                return false;
            }
            $found = strpos($name, $piece, $position + 1);
            if ($found === false) {
                return false;
            }
            $position = $found + strlen($piece);
        }

        return $length - strlen($tail) >= $position + 1;
    }
}
