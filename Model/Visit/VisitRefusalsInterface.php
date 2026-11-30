<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Visit;

/**
 * The answers that refuse a visit report, each one ending the call
 *
 * Every method throws. A browser sends a visit report once and never again, whatever the answer, so a refusal only
 * tells a caller that is not the storefront's own script what it did wrong. No refusal echoes what the caller sent.
 */
interface VisitRefusalsInterface
{
    /**
     * The kind is not a visit kind
     *
     * @return never
     */
    public function invalidKind(): never;

    /**
     * The caller, or the store as a whole, sent too many visit reports in the current window
     *
     * @return never
     */
    public function throttled(): never;
}
