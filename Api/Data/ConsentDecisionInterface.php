<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * A visitor's decision as the browser reports it to the server, exactly as it arrived
 *
 * Nothing here is checked: every value is what an anonymous caller sent, or the empty default of a field it left
 * out. The JSON body's keys are `consentId`, `replacesId`, `method`, `codes`, `revision`, `decidedAt`,
 * `policyHash`, `source` and `page`; the last two may be left out, as a script older than them leaves them out. The
 * codes are the granted category codes, as the consent cookie holds them. The store is never a field: it is the
 * store the request's address names.
 *
 * @api
 */
interface ConsentDecisionInterface
{
    /**
     * The id the browser gave the consent
     *
     * @return string
     */
    public function getConsentId(): string;

    /**
     * The consent this one replaces, as the browser says; null when it replaces none
     *
     * @return string|null
     */
    public function getReplacesId(): ?string;

    /**
     * What the visitor did, spelled as a decision method's value
     *
     * @return string
     */
    public function getMethod(): string;

    /**
     * The granted category codes, as the consent cookie holds them
     *
     * @return string[]
     */
    public function getCodes(): array;

    /**
     * The policy revision the decision was made under
     *
     * @return int
     */
    public function getRevision(): int;

    /**
     * When the browser says the decision was made, in unix seconds
     *
     * @return int
     */
    public function getDecidedAt(): int;

    /**
     * The hash of the policy snapshot the page showed the visitor
     *
     * @return string
     */
    public function getPolicyHash(): string;

    /**
     * Where on the storefront the decision was made, spelled as a decision source's value; empty when not sent
     *
     * @return string
     */
    public function getSource(): string;

    /**
     * The path of the page the decision was made on, without query or fragment; empty when not sent
     *
     * @return string
     */
    public function getPage(): string;
}
