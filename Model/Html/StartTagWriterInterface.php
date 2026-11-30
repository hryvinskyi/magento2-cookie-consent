<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

/**
 * Writes a start tag anew from its original bytes, changing only what it is told to
 */
interface StartTagWriterInterface
{
    /**
     * The tag with attributes added after its name and some of its byte ranges replaced
     *
     * Every byte the edits do not name is copied as it was. `$added` maps an attribute name to its text; each is
     * written after the element name, in this order, as ` name="escaped text"`. `$replaced` lists a start offset,
     * an end offset and the bytes put in their place, inside the tag after its name, in document order and not
     * overlapping.
     *
     * @param string $html the document the tag was found in
     * @param HtmlTagInterface $tag
     * @param array<string,string> $added
     * @param list<array{0:int,1:int,2:string}> $replaced
     * @return string
     */
    public function write(string $html, HtmlTagInterface $tag, array $added, array $replaced = []): string;
}
