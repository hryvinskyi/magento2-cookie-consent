<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentDecisionInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\DecisionField;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\InvalidDecisionFieldException;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\ParsedDecision;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\ParsedDecisionFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotHash;

/**
 * Turns a decision body into checked values, or refuses the first field that is wrong, in the body's key order
 *
 * The consent id is a lower-case UUID v4; the replaced consent is absent or another lower-case UUID v4; the method
 * one of the decision methods; the codes a list of one to 32 category codes in the grammar, none repeated (a
 * decided consent always grants at least the essential category, so its cookie never holds none); the revision 1
 * to 999 999 999; the decided time ten digits of unix seconds; the policy hash 64 lower-case hexadecimal
 * characters. Only the shape is checked here: whether the decision is the one the named policy yields is the
 * recorder's question.
 *
 * Where the decision was made is never a reason to refuse it: a source that is not a decision source's value is
 * kept as unknown, and a page that is not a bare path — a query string, a fragment, a control character, more than
 * 255 bytes, invalid UTF-8, no leading `/` — is kept as empty. The storefront script sends the path alone; the
 * server holds to that whatever it receives, because a query string can carry personal data.
 */
class DecisionParser
{
    private const MAX_CODES = 32;
    private const MAX_REVISION = 999999999;
    private const FIRST_SECOND = 1000000000;
    private const LAST_SECOND = 9999999999;

    /**
     * @param ConsentIdGrammar $consentIds
     * @param CategoryCodeGrammarInterface $codes
     * @param SnapshotHash $hashes
     * @param ParsedDecisionFactoryInterface $parsedDecisions
     * @param PagePath $pagePaths
     */
    public function __construct(
        private readonly ConsentIdGrammar $consentIds,
        private readonly CategoryCodeGrammarInterface $codes,
        private readonly SnapshotHash $hashes,
        private readonly ParsedDecisionFactoryInterface $parsedDecisions,
        private readonly PagePath $pagePaths
    ) {
    }

    /**
     * The decision's checked values
     *
     * @param ConsentDecisionInterface $decision
     * @return ParsedDecision
     * @throws InvalidDecisionFieldException naming the first field that is wrong
     */
    public function parse(ConsentDecisionInterface $decision): ParsedDecision
    {
        $consentId = $decision->getConsentId();
        $this->require($this->consentIds->isValid($consentId), DecisionField::ConsentId);

        $replacesId = $decision->getReplacesId();
        $this->require(
            $replacesId === null || ($replacesId !== $consentId && $this->consentIds->isValid($replacesId)),
            DecisionField::ReplacesId
        );

        $method = DecisionMethod::tryFrom($decision->getMethod())
            ?? throw new InvalidDecisionFieldException(DecisionField::Method);

        $codes = $decision->getCodes();
        $this->require(array_is_list($codes) && $this->areGrantedCodes($codes), DecisionField::Codes);

        $revision = $decision->getRevision();
        $this->require($revision >= 1 && $revision <= self::MAX_REVISION, DecisionField::Revision);

        $decidedAt = $decision->getDecidedAt();
        $this->require(
            $decidedAt >= self::FIRST_SECOND && $decidedAt <= self::LAST_SECOND,
            DecisionField::DecidedAt
        );

        $policyHash = $decision->getPolicyHash();
        $this->require($this->hashes->isValid($policyHash), DecisionField::PolicyHash);

        return $this->parsedDecisions->create(
            $consentId,
            $replacesId,
            $method,
            array_values($codes),
            $revision,
            $decidedAt,
            $policyHash,
            DecisionSource::tryFrom($decision->getSource()) ?? DecisionSource::Unknown,
            $this->pagePaths->isValid($decision->getPage()) ? $decision->getPage() : ''
        );
    }

    /**
     * Whether the codes are one to 32 distinct category codes in the grammar
     *
     * @param string[] $codes
     * @return bool
     */
    private function areGrantedCodes(array $codes): bool
    {
        $count = count($codes);
        if ($count === 0 || $count > self::MAX_CODES || count(array_unique($codes)) !== $count) {
            return false;
        }
        foreach ($codes as $code) {
            if (!$this->codes->isValid($code)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Refuse the field unless the condition holds
     *
     * @param bool $holds
     * @param DecisionField $field
     * @return void
     * @throws InvalidDecisionFieldException
     */
    private function require(bool $holds, DecisionField $field): void
    {
        if (!$holds) {
            throw new InvalidDecisionFieldException($field);
        }
    }
}
