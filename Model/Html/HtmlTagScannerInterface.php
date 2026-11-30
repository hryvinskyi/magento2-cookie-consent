<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

/**
 * Finds the `<script>` and `<iframe>` start tags of an HTML document in one pass over it
 *
 * Markup a browser does not read as a tag is not reported: a comment, the content of an element whose content is
 * text (a script's, a style's, a text area's, a title's…). Where the document stops being well formed — a tag, a
 * comment or an element's text that never ends — the scan stops: nothing after that point is reported.
 */
interface HtmlTagScannerInterface
{
    /**
     * The start tags, in document order; their ranges never overlap
     *
     * @param string $html
     * @return list<HtmlTagInterface>
     */
    public function scan(string $html): array;
}
