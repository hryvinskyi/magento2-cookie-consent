<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

/**
 * The answers that refuse a rule hit report, each one ending the call
 *
 * Every method throws. The storefront's script sends each report once, whatever the answer, so a refusal only tells
 * a caller that is not that script what it did wrong. No refusal echoes what the caller sent.
 */
interface HitRefusalsInterface
{
    /**
     * The hits are not a list of at most the most hits, each a rule id, one space and an address
     *
     * @return never
     */
    public function invalidHits(): never;

    /**
     * The caller, or the store as a whole, sent too many hit reports in the current window
     *
     * @return never
     */
    public function throttled(): never;
}
