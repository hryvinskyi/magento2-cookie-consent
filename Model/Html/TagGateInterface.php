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
 * Holds back one kind of element: asks the rule set about a start tag and writes its held-back form
 *
 * One gate per element name, in the `gates` argument of Hryvinskyi\CookieConsent\Model\Html\HtmlGate. A gate is
 * only handed tags that carry no `data-consent-category`.
 */
interface TagGateInterface
{
    /**
     * The start tag as it must leave the server, or null when no rule holds it back
     *
     * @param string $html the document the tag was found in
     * @param HtmlTagInterface $tag
     * @param RuleSetInterface $rules
     * @return string|null
     */
    public function rewrite(string $html, HtmlTagInterface $tag, RuleSetInterface $rules): ?string;
}
