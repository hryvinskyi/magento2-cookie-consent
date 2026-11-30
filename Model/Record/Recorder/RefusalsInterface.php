<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Recorder;

/**
 * The answers that refuse a decision, each one ending the call
 *
 * Every method throws. What each refusal tells the browser is part of the contract: the browser drops a decision
 * refused as not managed, malformed or conflicting, and keeps one refused as throttled or to be retried later.
 * No refusal echoes a value the caller sent.
 */
interface RefusalsInterface
{
    /**
     * Consent is not managed on the store: nothing is there to take a decision
     *
     * @return never
     */
    public function notManaged(): never;

    /**
     * A field is malformed, or the decision is not the one the policy yields; names the field only
     *
     * @param DecisionField $field
     * @return never
     */
    public function invalidField(DecisionField $field): never;

    /**
     * The caller, or the store as a whole, sent too many decisions in the current window
     *
     * @return never
     */
    public function throttled(): never;

    /**
     * The server cannot judge the decision yet; the caller should send it again after the given seconds
     *
     * @param int $seconds
     * @return never
     */
    public function retryLater(int $seconds): never;

    /**
     * A record under the consent id holds another decision
     *
     * @return never
     */
    public function conflict(): never;
}
