<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

/**
 * Records a visitor's decision as the server's proof of it, at most once per consent id
 *
 * The caller is anonymous and may repeat, race or lie, so the server decides again under the policy snapshot the
 * decision names and keeps only what it derived itself, besides the consent id, the replaced consent and the
 * decided time, each checked. The store is the request's own.
 *
 * Each refusal is a web API error with an HTTP status the browser acts on, and nothing after a refusal happens:
 * - 404 — consent is not managed on the store;
 * - 400 — a field of the decision is malformed, or the decision is not the one the policy yields; the message
 *   names the field, never its value;
 * - 429 — this caller, or the store as a whole, sent too many decisions in the last minute;
 * - 503 with `Retry-After` — the server has not stored the policy snapshot the hash names yet;
 * - 409 — a record under the consent id holds another decision; nothing is written and no cookie is set.
 *
 * The same decision sent again is answered with the same receipt. The call that writes the record dispatches
 * {@see self::EVENT_RECORDED} with the stored record under `record`; a repeat dispatches nothing.
 *
 * @api
 */
interface ConsentRecorderInterface
{
    /** Dispatched once per record, by the call that wrote it; the stored record is under `record` */
    public const EVENT_RECORDED = 'hryvinskyi_cookie_consent_decision_recorded';

    /**
     * Record the decision and answer with its receipt
     *
     * @param \Hryvinskyi\CookieConsent\Api\Data\ConsentDecisionInterface $decision
     * @return \Hryvinskyi\CookieConsent\Api\Data\ConsentReceiptInterface
     * @throws \Magento\Framework\Webapi\Exception
     */
    public function record(
        \Hryvinskyi\CookieConsent\Api\Data\ConsentDecisionInterface $decision
    ): \Hryvinskyi\CookieConsent\Api\Data\ConsentReceiptInterface;
}
