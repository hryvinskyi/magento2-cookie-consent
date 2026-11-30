<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Html;

use Hryvinskyi\CookieConsent\Api\RuleSetInterface;

/**
 * Holds back, in a finished HTML document, the scripts and embedded frames a store's blocking rules name
 *
 * The answer depends on the document and the rule set alone, never on a visitor: the page it is applied to is
 * cached and served to everyone.
 */
interface HtmlGateInterface
{
    /**
     * The document with every matching start tag in its held-back form; with no tag matching, the very same bytes
     *
     * @param string $html
     * @param RuleSetInterface $rules
     * @return string
     * @throws \Throwable the document could not be read or written; it must then be sent as it was
     */
    public function gate(string $html, RuleSetInterface $rules): string;
}
