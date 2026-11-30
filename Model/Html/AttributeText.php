<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

/**
 * Attribute text in UTF-8, read in one pass over the value
 *
 * Decoding resolves a numeric reference, decimal or hexadecimal, with or without its `;`, as a browser does: zero,
 * a surrogate and a code point above U+10FFFF become U+FFFD. A named reference is resolved when it ends with `;`
 * and is the name the platform's HTML5 table gives its character (`&amp;`, `&period;`, `&sol;`…); a second name of
 * the same character (`&AMP;`) and a legacy name without its `;` stay as written. Escaping writes `&`, `<`, `>`,
 * `"` and `'` as references and replaces a byte sequence that is not UTF-8.
 */
class AttributeText implements AttributeTextInterface
{
    private const REPLACEMENT = "\u{FFFD}";
    private const NAME_CHARACTERS = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    private const DECIMAL = '0123456789';
    private const HEXADECIMAL = '0123456789abcdefABCDEF';

    /** More digits than this name a code point above U+10FFFF whatever they are */
    private const MAX_DIGITS = 8;

    private const ESCAPED = ['&' => '&amp;', '"' => '&quot;', '<' => '&lt;', '>' => '&gt;', "'" => '&#039;'];

    /**
     * Reference (`&name;`) → character, built the first time a named reference is read
     *
     * @var array<string, string>|null
     */
    private ?array $named = null;

    /**
     * @inheritDoc
     */
    public function decode(string $raw): string
    {
        if (!str_contains($raw, '&')) {
            return $raw;
        }
        $length = strlen($raw);
        $decoded = '';
        $cursor = 0;
        while (($ampersand = strpos($raw, '&', $cursor)) !== false) {
            [$text, $end] = $this->reference($raw, $ampersand + 1, $length) ?? ['&', $ampersand + 1];
            $decoded .= substr($raw, $cursor, $ampersand - $cursor) . $text;
            $cursor = $end;
        }

        return $decoded . substr($raw, $cursor);
    }

    /**
     * @inheritDoc
     */
    public function escape(string $text): string
    {
        $valid = mb_check_encoding($text, 'UTF-8') ? $text : mb_scrub($text, 'UTF-8');

        return strtr($valid, self::ESCAPED);
    }

    /**
     * The character a reference stands for and where the text after it starts; null when it is no reference
     *
     * @param string $raw
     * @param int $start just after the `&`
     * @param int $length
     * @return array{0: string, 1: int}|null
     */
    private function reference(string $raw, int $start, int $length): ?array
    {
        if (($raw[$start] ?? '') === '#') {
            return $this->numeric($raw, $start + 1);
        }
        $size = strspn($raw, self::NAME_CHARACTERS, $start);
        if ($size === 0 || $start + $size >= $length || $raw[$start + $size] !== ';') {
            return null;
        }
        $character = $this->named()['&' . substr($raw, $start, $size) . ';'] ?? null;

        return $character === null ? null : [$character, $start + $size + 1];
    }

    /**
     * A numeric reference from just after its `#`
     *
     * @param string $raw
     * @param int $start
     * @return array{0: string, 1: int}|null
     */
    private function numeric(string $raw, int $start): ?array
    {
        $hexadecimal = ($raw[$start] ?? '') === 'x' || ($raw[$start] ?? '') === 'X';
        $digitsStart = $hexadecimal ? $start + 1 : $start;
        $count = strspn($raw, $hexadecimal ? self::HEXADECIMAL : self::DECIMAL, $digitsStart);
        if ($count === 0) {
            return null;
        }
        $digits = ltrim(substr($raw, $digitsStart, $count), '0');
        $end = $digitsStart + $count;
        if (($raw[$end] ?? '') === ';') {
            ++$end;
        }
        if (strlen($digits) > self::MAX_DIGITS) {
            return [self::REPLACEMENT, $end];
        }
        $code = $hexadecimal ? (int) hexdec($digits === '' ? '0' : $digits) : (int) $digits;

        return [$this->character($code), $end];
    }

    /**
     * The UTF-8 bytes of a code point, or U+FFFD for one a browser does not let a reference produce
     *
     * @param int $code
     * @return string
     */
    private function character(int $code): string
    {
        if ($code === 0 || $code > 0x10FFFF || ($code >= 0xD800 && $code <= 0xDFFF)) {
            return self::REPLACEMENT;
        }
        return mb_chr($code, 'UTF-8');
    }

    /**
     * The named references the platform knows, each to its character
     *
     * @return array<string, string>
     */
    private function named(): array
    {
        return $this->named ??= array_flip(get_html_translation_table(HTML_ENTITIES, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
