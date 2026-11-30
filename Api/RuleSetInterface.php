<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\RuleMatchInterface;

/**
 * Finds the category that gates a script or an embed
 *
 * A value built once from a list of blocking rules: an instance comes from RuleSetFactoryInterface, never from
 * injection. Only the rules of the asked target take part. Among those that match, for an address an exact host
 * wins over a `*.` host, of two `*.` hosts the longer host pattern, then the longer path prefix; for an inline
 * script the longer fragment; remaining ties go to the rule given first. The storefront script resolves the same
 * way; the shared rule vectors pin both.
 *
 * @api
 */
interface RuleSetInterface
{
    /**
     * The category that gates an external script, by its address
     *
     * @param string $src
     * @return RuleMatchInterface|null
     */
    public function forScript(string $src): ?RuleMatchInterface;

    /**
     * The category that gates an inline script, by its text
     *
     * @param string $text
     * @return RuleMatchInterface|null
     */
    public function forInlineScript(string $text): ?RuleMatchInterface;

    /**
     * The category that gates an embedded frame, by its address
     *
     * @param string $src
     * @return RuleMatchInterface|null
     */
    public function forEmbed(string $src): ?RuleMatchInterface;
}
