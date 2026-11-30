<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What a blocking rule recognises
 *
 * For a script or an embed address: a host, optionally led by `*.` (one or more labels), with an optional path
 * prefix; the host is stored lower-cased, the path as written. For an inline script: a literal fragment of 4 to 256
 * printable ASCII characters its text contains. The storefront script reads a subject and matches the same way;
 * the shared rule vectors pin both.
 *
 * @api
 */
interface RulePatternInterface
{
    /**
     * What the pattern is matched against
     *
     * @return RuleTarget
     */
    public function getTarget(): RuleTarget;

    /**
     * The pattern as stored
     *
     * @return string
     */
    public function getValue(): string;

    /**
     * Whether the subject (an address, or a script's text) matches the pattern
     *
     * @param string $subject
     * @return bool
     */
    public function matches(string $subject): bool;
}
