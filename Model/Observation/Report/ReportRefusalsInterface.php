<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Report;

/**
 * The answers that refuse a browser's report, each one ending the call
 *
 * Every method throws. A browser treats anything but acceptance as a report it does not send again, so a refusal
 * only tells a caller that is not the storefront's own script what it did wrong. No refusal echoes a value the
 * caller sent.
 */
interface ReportRefusalsInterface
{
    /**
     * A field is malformed; names the field only
     *
     * @param ReportField $field
     * @return never
     */
    public function invalidField(ReportField $field): never;

    /**
     * The caller, or the store as a whole, sent too many reports in the current window
     *
     * @return never
     */
    public function throttled(): never;
}
