<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

/**
 * A tokenizer that reads a document once, front to back, the way a browser's HTML tokenizer reads it
 *
 * Its states are methods: text (up to the next `<`), markup declaration (a comment, or a bogus comment up to the
 * next `>` — a doctype, a processing instruction, a CDATA section outside foreign content), end tag, start tag
 * with its attributes (name, then a value quoted with `"` or `'`, unquoted, or none), and the content of an element
 * whose content is text, which runs up to that element's own end tag. Each state only moves forward and searches
 * with plain substring functions, so a document costs time in proportion to its length whatever it holds: there is
 * no regular expression over the document and nothing that backtracks.
 *
 * A script's text runs to the first `</script` (any letter case) that a space, `/` or `>` follows. A `<noscript>`
 * is read as markup, so a frame or script it holds is reported too. Where the document stops being well formed —
 * a tag, a comment or an element's text that never ends — the scan stops there; a start tag that is complete is
 * still reported, because a browser still runs or loads it.
 *
 * @phpstan-import-type Attribute from HtmlTagInterface
 */
class HtmlTagScanner implements HtmlTagScannerInterface
{
    /** What a browser reads as space between the parts of a tag */
    private const WHITESPACE = " \t\n\f\r";

    /** What ends an element name */
    private const NAME_END = " \t\n\f\r/>";

    /** What ends an attribute name after its first character */
    private const ATTRIBUTE_NAME_END = " \t\n\f\r/>=";

    /** What ends an unquoted attribute value */
    private const UNQUOTED_END = " \t\n\f\r>";

    private const LETTERS = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /** The elements whose start tags are reported */
    private const REPORTED = ['script' => true, 'iframe' => true];

    /** The elements whose content is text up to their own end tag: no tag inside them is a tag */
    private const TEXT_CONTENT = [
        'script' => true,
        'iframe' => true,
        'style' => true,
        'textarea' => true,
        'title' => true,
        'xmp' => true,
        'noembed' => true,
        'noframes' => true,
    ];

    /** The element after whose start tag the whole rest of the document is text */
    private const PLAINTEXT = 'plaintext';

    /** The quote characters that open a quoted attribute value */
    private const QUOTES = ['"' => AttributeQuote::Double, "'" => AttributeQuote::Single];

    /**
     * @param HtmlTagFactoryInterface $tags
     */
    public function __construct(private readonly HtmlTagFactoryInterface $tags)
    {
    }

    /**
     * @inheritDoc
     */
    public function scan(string $html): array
    {
        $found = [];
        $length = strlen($html);
        $position = 0;
        while (($open = strpos($html, '<', $position)) !== false) {
            $next = $this->markup($html, $length, $open, $found);
            if ($next === null) {
                break;
            }
            $position = $next;
        }

        return $found;
    }

    /**
     * Reads the markup that starts at a `<`; answers where the text after it starts, or null when it never ends
     *
     * A `<` that opens nothing is text.
     *
     * @param string $html
     * @param int $length
     * @param int $open
     * @param list<HtmlTagInterface> $found
     * @return int|null
     */
    private function markup(string $html, int $length, int $open, array &$found): ?int
    {
        $next = $html[$open + 1] ?? '';
        if ($next === '!') {
            return substr($html, $open + 2, 2) === '--'
                ? $this->comment($html, $open + 4)
                : $this->bogusComment($html, $open + 2);
        }
        if ($next === '/') {
            return $this->endTag($html, $length, $open + 2);
        }
        if ($next === '?') {
            return $this->bogusComment($html, $open + 2);
        }
        if ($next !== '' && strspn($next, self::LETTERS) === 1) {
            return $this->startTag($html, $length, $open, $found);
        }

        return $open + 1;
    }

    /**
     * A comment, from just after its `<!--` to its `-->` (or `--!>`); `<!-->` and `<!--->` are whole comments
     *
     * @param string $html
     * @param int $position
     * @return int|null
     */
    private function comment(string $html, int $position): ?int
    {
        if (($html[$position] ?? '') === '>') {
            return $position + 1;
        }
        if (substr($html, $position, 2) === '->') {
            return $position + 2;
        }
        $from = $position;
        while (($dashes = strpos($html, '--', $from)) !== false) {
            if (($html[$dashes + 2] ?? '') === '>') {
                return $dashes + 3;
            }
            if (substr($html, $dashes + 2, 2) === '!>') {
                return $dashes + 4;
            }
            $from = $dashes + 1;
        }

        return null;
    }

    /**
     * Markup a browser reads as a comment up to the next `>`
     *
     * @param string $html
     * @param int $position
     * @return int|null
     */
    private function bogusComment(string $html, int $position): ?int
    {
        $close = strpos($html, '>', $position);

        return $close === false ? null : $close + 1;
    }

    /**
     * An end tag, from just after its `</`; its attributes are read only to find where it ends
     *
     * @param string $html
     * @param int $length
     * @param int $position
     * @return int|null
     */
    private function endTag(string $html, int $length, int $position): ?int
    {
        $first = $html[$position] ?? '';
        if ($first === '') {
            return null;
        }
        if ($first === '>') {
            return $position + 1;
        }
        if (strspn($first, self::LETTERS) !== 1) {
            return $this->bogusComment($html, $position);
        }
        $tag = $this->attributes($html, $length, $position + strcspn($html, self::NAME_END, $position), false);

        return $tag === null ? null : $tag['end'];
    }

    /**
     * A start tag, and the content after it when that content is text; a script or a frame is reported
     *
     * @param string $html
     * @param int $length
     * @param int $open
     * @param list<HtmlTagInterface> $found
     * @return int|null
     */
    private function startTag(string $html, int $length, int $open, array &$found): ?int
    {
        $nameEnd = $open + 1 + strcspn($html, self::NAME_END, $open + 1);
        if ($nameEnd >= $length) {
            return null;
        }
        $name = strtolower(substr($html, $open + 1, $nameEnd - $open - 1));
        $reported = isset(self::REPORTED[$name]);
        $tag = $this->attributes($html, $length, $nameEnd, $reported);
        if ($tag === null || $name === self::PLAINTEXT) {
            return null;
        }
        $end = $tag['end'];
        if (!isset(self::TEXT_CONTENT[$name])) {
            if ($reported) {
                $found[] = $this->tags->create($name, $open, $end, $nameEnd, $tag['attributes']);
            }

            return $end;
        }

        $close = $this->closingTag($html, $length, $end, $name);
        if ($reported) {
            $found[] = $this->tags->create($name, $open, $end, $nameEnd, $tag['attributes'], $end, $close ?? $length);
        }

        return $close;
    }

    /**
     * The attributes of a tag, from just after its name up to its closing `>`; null when the tag never ends
     *
     * @param string $html
     * @param int $length
     * @param int $position
     * @param bool $collect whether the attributes are kept, or only read past
     * @return array{end: int, attributes: list<Attribute>}|null
     */
    private function attributes(string $html, int $length, int $position, bool $collect): ?array
    {
        $attributes = [];
        while (true) {
            $position += strspn($html, self::WHITESPACE, $position);
            $char = $html[$position] ?? '';
            if ($char === '') {
                return null;
            }
            if ($char === '>') {
                return ['end' => $position + 1, 'attributes' => $attributes];
            }
            if ($char === '/') {
                ++$position;
                continue;
            }
            $read = $this->attribute($html, $length, $position);
            if ($read === null) {
                return null;
            }
            if ($collect) {
                $attributes[] = $read[0];
            }
            $position = $read[1];
        }
    }

    /**
     * One attribute starting at the first character of its name, and where reading goes on after it
     *
     * The first character belongs to the name whatever it is, an `=` included, as a browser reads it.
     *
     * @param string $html
     * @param int $length
     * @param int $start
     * @return array{0: Attribute, 1: int}|null
     */
    private function attribute(string $html, int $length, int $start): ?array
    {
        $nameEnd = $start + 1 + strcspn($html, self::ATTRIBUTE_NAME_END, $start + 1);
        if ($nameEnd >= $length) {
            return null;
        }
        $name = strtolower(substr($html, $start, $nameEnd - $start));
        $equals = $nameEnd + strspn($html, self::WHITESPACE, $nameEnd);
        if (($html[$equals] ?? '') !== '=') {
            return [$this->read($name, '', AttributeQuote::Absent, $start, $nameEnd, $nameEnd), $equals];
        }

        $valueStart = $equals + 1 + strspn($html, self::WHITESPACE, $equals + 1);
        $first = $html[$valueStart] ?? '';
        if ($first === '') {
            return null;
        }
        $quote = self::QUOTES[$first] ?? null;
        if ($quote !== null) {
            $close = strpos($html, $first, $valueStart + 1);
            if ($close === false) {
                return null;
            }
            $value = substr($html, $valueStart + 1, $close - $valueStart - 1);

            return [$this->read($name, $value, $quote, $start, $nameEnd, $close + 1), $close + 1];
        }
        if ($first === '>') {
            return [$this->read($name, '', AttributeQuote::Unquoted, $start, $nameEnd, $equals + 1), $valueStart];
        }
        $valueEnd = $valueStart + strcspn($html, self::UNQUOTED_END, $valueStart);
        if ($valueEnd >= $length) {
            return null;
        }
        $value = substr($html, $valueStart, $valueEnd - $valueStart);

        return [$this->read($name, $value, AttributeQuote::Unquoted, $start, $nameEnd, $valueEnd), $valueEnd];
    }

    /**
     * An attribute as the tag reports it
     *
     * @param string $name
     * @param string $value
     * @param AttributeQuote $quote
     * @param int $start
     * @param int $nameEnd
     * @param int $end
     * @return Attribute
     */
    private function read(
        string $name,
        string $value,
        AttributeQuote $quote,
        int $start,
        int $nameEnd,
        int $end
    ): array {
        return [
            'name' => $name,
            'value' => $value,
            'quote' => $quote,
            'start' => $start,
            'nameEnd' => $nameEnd,
            'end' => $end,
        ];
    }

    /**
     * Where the end tag of an element whose content is text begins; null when the document has none
     *
     * That is the first `</` with the element's name in any letter case, followed by a space, `/` or `>`.
     *
     * @param string $html
     * @param int $length
     * @param int $from
     * @param string $name lower-case
     * @return int|null
     */
    private function closingTag(string $html, int $length, int $from, string $name): ?int
    {
        $size = strlen($name);
        while (($candidate = strpos($html, '</', $from)) !== false) {
            $after = $candidate + 2 + $size;
            if ($after < $length
                && strspn($html[$after], self::NAME_END) === 1
                && strtolower(substr($html, $candidate + 2, $size)) === $name
            ) {
                return $candidate;
            }
            $from = $candidate + 2;
        }

        return null;
    }
}
