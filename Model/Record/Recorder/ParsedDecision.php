<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Recorder;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;

/**
 * A decision body whose every field has the shape it must have
 *
 * The consent id is a lower-case UUID v4; the replaced consent is null or another lower-case UUID v4; the method
 * a decision method; the codes one to 32 distinct category codes, in the order sent; the revision 1 to
 * 999 999 999; the decided time ten digits of unix seconds; the policy hash 64 lower-case hexadecimal characters;
 * the source a decision source, unknown when the browser sent none or one the server does not know; the page a
 * path as a record keeps it, or empty. Only the decision parser creates one, after checking all of that. The shape
 * says nothing about whether the decision is the one the policy yields. The replaced consent comes last and
 * defaults to null, so a decision that replaces none is created by leaving the key out.
 */
class ParsedDecision
{
    /**
     * @param string $consentId
     * @param DecisionMethod $method
     * @param list<string> $codes
     * @param int $revision
     * @param int $decidedAt
     * @param string $policyHash
     * @param DecisionSource $source
     * @param string $page
     * @param string|null $replacesId
     */
    public function __construct(
        private readonly string $consentId,
        private readonly DecisionMethod $method,
        private readonly array $codes,
        private readonly int $revision,
        private readonly int $decidedAt,
        private readonly string $policyHash,
        private readonly DecisionSource $source,
        private readonly string $page,
        private readonly ?string $replacesId = null
    ) {
    }

    /**
     * The consent id, a lower-case UUID v4
     *
     * @return string
     */
    public function getConsentId(): string
    {
        return $this->consentId;
    }

    /**
     * The replaced consent, a lower-case UUID v4 other than the consent id; null when there is none
     *
     * @return string|null
     */
    public function getReplacesId(): ?string
    {
        return $this->replacesId;
    }

    /**
     * What the visitor did
     *
     * @return DecisionMethod
     */
    public function getMethod(): DecisionMethod
    {
        return $this->method;
    }

    /**
     * The granted codes the browser holds, distinct, in the order sent
     *
     * @return list<string>
     */
    public function getCodes(): array
    {
        return $this->codes;
    }

    /**
     * The revision the browser decided under
     *
     * @return int
     */
    public function getRevision(): int
    {
        return $this->revision;
    }

    /**
     * When the browser says the decision was made, in unix seconds
     *
     * @return int
     */
    public function getDecidedAt(): int
    {
        return $this->decidedAt;
    }

    /**
     * The hash of the policy snapshot the browser was shown
     *
     * @return string
     */
    public function getPolicyHash(): string
    {
        return $this->policyHash;
    }

    /**
     * Where on the storefront the decision was made; unknown when the browser did not say or said something else
     *
     * @return DecisionSource
     */
    public function getSource(): DecisionSource
    {
        return $this->source;
    }

    /**
     * The path of the page the decision was made on; empty when the browser sent none, or more than a path
     *
     * @return string
     */
    public function getPage(): string
    {
        return $this->page;
    }
}
