<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * Takes a visitor's browser's report that a visit began, with the visit's kind
 *
 * Only browsers in the observation sample report, once per browser session, and only while visit counting is on.
 * The report holds the kind and nothing else: no id, no address, no page. The caller is anonymous, so a report
 * never says what it weighs: the server counts it as the visits the sample stands for, read from its own setting
 * when the report arrives. Only the day is kept, never a finer time, and nothing the caller sent is logged.
 *
 * The answer is `true` whenever the report was taken or deliberately ignored — also where consent is not managed on
 * the store, counting is off, the sample is 0 or the request is a test request: the browser need not know. A
 * refusal is a web API error:
 * - 400 — the kind is not a visit kind; the message never echoes it;
 * - 429 — this caller, or the store as a whole, sent too many visit reports in the last minute.
 * Nothing after a refusal happens.
 *
 * @api
 */
interface VisitReportInterface
{
    /**
     * Report that a visit began
     *
     * @param string $kind a {@see \Hryvinskyi\CookieConsent\Api\Data\VisitKind} value
     * @return bool
     * @throws \Magento\Framework\Webapi\Exception
     */
    public function report(string $kind): bool;
}
