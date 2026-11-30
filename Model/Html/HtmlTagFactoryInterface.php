<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

/**
 * Creates the start tags the scanner reports
 *
 * @phpstan-import-type Attribute from HtmlTagInterface
 */
interface HtmlTagFactoryInterface
{
    /**
     * A start tag found in a document
     *
     * @param string $name lower-case element name
     * @param int $start offset of the `<`
     * @param int $end offset just after the closing `>`
     * @param int $nameEnd offset just after the element name
     * @param list<Attribute> $attributes every attribute, in the order written
     * @param int|null $textStart where the element's text begins, for an element whose content is text
     * @param int|null $textEnd where that text ends
     * @return HtmlTagInterface
     */
    public function create(
        string $name,
        int $start,
        int $end,
        int $nameEnd,
        array $attributes,
        ?int $textStart = null,
        ?int $textEnd = null
    ): HtmlTagInterface;
}
