<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

/**
 * A start tag of a document as the scanner found it, by byte offsets into that document
 *
 * Offsets count bytes, not characters, and every end is exclusive. An attribute's name is lower-cased; its value is
 * the raw text between its quotes (or after `=` when unquoted), character references not decoded. A tag may carry
 * an attribute name twice: a browser keeps the first, and so do `attribute()` and `has()`, while
 * `getAttributes()` lists every one in the order written.
 *
 * @phpstan-type Attribute array{
 *     name: string,
 *     value: string,
 *     quote: AttributeQuote,
 *     start: int,
 *     nameEnd: int,
 *     end: int
 * }
 */
interface HtmlTagInterface
{
    /**
     * The element's name, lower-cased
     *
     * @return string
     */
    public function getName(): string;

    /**
     * The offset of the tag's `<`
     *
     * @return int
     */
    public function getStart(): int;

    /**
     * The offset just after the tag's closing `>`
     *
     * @return int
     */
    public function getEnd(): int;

    /**
     * The offset just after the element's name, where an attribute can be inserted
     *
     * @return int
     */
    public function getNameEnd(): int;

    /**
     * Every attribute, in the order written
     *
     * Each is its name, raw value, quoting, and the offsets of its first byte, of the end of its name and of its end
     * (after the closing quote when quoted).
     *
     * @return list<Attribute>
     */
    public function getAttributes(): array;

    /**
     * The raw value of the first attribute of the name; an empty string for one written without a value
     *
     * @param string $name lower-case
     * @return string|null null when the tag has no such attribute
     */
    public function attribute(string $name): ?string;

    /**
     * Whether the tag has an attribute of the name
     *
     * @param string $name lower-case
     * @return bool
     */
    public function has(string $name): bool;

    /**
     * Where the text of an element whose content is text begins (a script's), or null for any other element
     *
     * @return int|null
     */
    public function getTextStart(): ?int;

    /**
     * Where that text ends: at the element's end tag, or at the end of the document when it has none
     *
     * @return int|null
     */
    public function getTextEnd(): ?int;
}
