<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\CookieConsent\Api\ConsentCookieIssuerInterface;
use Hryvinskyi\CookieConsent\Api\ConsentRecorderInterface;
use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentDecisionInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentReceiptInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\DecisionPolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionReason;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Hryvinskyi\CookieConsent\Model\Client\ClientFingerprint;
use Hryvinskyi\CookieConsent\Model\Client\ClientFingerprintInterface;
use Hryvinskyi\CookieConsent\Model\Client\ClientThrottleInterface;
use Hryvinskyi\CookieConsent\Model\Config\RecordSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\ConsentReceiptFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\DecisionField;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\InvalidDecisionFieldException;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\ParsedDecision;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\RefusalsInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Magento\Framework\Event\ManagerInterface as EventManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Records a decision in nine steps, in this order; a refusal ends the call and nothing after it happens
 *
 * 1. Consent is managed on the request's store for the request (the admin store never is; a test request counts as
 *    managed).
 * 2. The body parses into checked values.
 * 3. The caller, then the store as a whole, is within its limit of decisions a minute.
 * 4. This store holds the policy snapshot the hash names; a hash it does not hold is "retry later", because the
 *    server may not have stored new wording yet.
 * 5. The decision is the one that snapshot's policy yields — not today's: the same revision, a decided time no
 *    more than the clock skew ahead and less than the policy's lifetime ago, and deciding again from the method
 *    and the codes grants exactly the codes sent, compared as a set.
 * 6. The record is written once per consent id, with the server's time and the caller's fingerprint and only
 *    what the server derived: the codes it granted, in the policy's order, and whether the request is a test
 *    request — never anything the caller sent marks a record as a test. Where the browser says the decision was
 *    made, its source and page, is kept as parsed. A stored record of another decision under the id is a
 *    conflict.
 * 7. The call whose insert wrote the row announces it.
 * 8. The consent cookie is set again where the request's own cookie holds this consent.
 * 9. The receipt carries the stored record's id and time, so a repeat gets the first call's answer.
 *
 * A decision for an older revision whose snapshot is stored is recorded all the same: it was made, and this is its
 * proof. A replaced consent nobody recorded is accepted: its receipt may never have arrived. Nothing runs inside a
 * transaction: the insert is one statement and decides on its own who wrote the row.
 */
class ConsentRecorder implements ConsentRecorderInterface
{
    /** How far ahead of the server's clock a decided time may lie, in seconds, as for every consent */
    public const CLOCK_SKEW = 300;

    /** How long a caller should wait before sending a decision whose snapshot is not stored yet, in seconds */
    public const RETRY_AFTER = 300;

    public const CLIENT_BUCKET = 'decision_client';
    public const STORE_BUCKET = 'decision_store';

    private const ADMIN_STORE_ID = 0;

    /**
     * @param CurrentStoreInterface $currentStore
     * @param ConsentActivityInterface $activity
     * @param DecisionParser $parser
     * @param ClientFingerprintInterface $fingerprints
     * @param RecordSettingsInterface $recordSettings
     * @param ClientThrottleInterface $clientThrottle
     * @param PolicySnapshotStoreInterface $snapshots
     * @param ClockInterface $clock
     * @param DecisionPolicyInterface $decisions
     * @param ConsentRecordFactoryInterface $records
     * @param ConsentRecordStoreInterface $recordStore
     * @param EventManagerInterface $events
     * @param ConsentCookieIssuerInterface $cookieIssuer
     * @param ConsentReceiptFactoryInterface $receipts
     * @param RefusalsInterface $refusals
     */
    public function __construct(
        private readonly CurrentStoreInterface $currentStore,
        private readonly ConsentActivityInterface $activity,
        private readonly DecisionParser $parser,
        private readonly ClientFingerprintInterface $fingerprints,
        private readonly RecordSettingsInterface $recordSettings,
        private readonly ClientThrottleInterface $clientThrottle,
        private readonly PolicySnapshotStoreInterface $snapshots,
        private readonly ClockInterface $clock,
        private readonly DecisionPolicyInterface $decisions,
        private readonly ConsentRecordFactoryInterface $records,
        private readonly ConsentRecordStoreInterface $recordStore,
        private readonly EventManagerInterface $events,
        private readonly ConsentCookieIssuerInterface $cookieIssuer,
        private readonly ConsentReceiptFactoryInterface $receipts,
        private readonly RefusalsInterface $refusals
    ) {
    }

    /**
     * @inheritDoc
     */
    public function record(ConsentDecisionInterface $decision): ConsentReceiptInterface
    {
        $storeId = $this->currentStore->id();
        if ($storeId === self::ADMIN_STORE_ID || !$this->activity->isActive($storeId)) {
            $this->refusals->notManaged();
        }

        try {
            $parsed = $this->parser->parse($decision);
        } catch (InvalidDecisionFieldException $e) {
            $this->refusals->invalidField($e->getField());
        }

        $fingerprint = $this->fingerprints->current();
        $this->throttle($storeId, $fingerprint);

        $policy = $this->snapshots->policyFor($storeId, $parsed->getPolicyHash())
            ?? $this->refusals->retryLater(self::RETRY_AFTER);

        $now = $this->clock->now()->getTimestamp();
        $state = $this->redecide($policy, $parsed, $now);

        $candidate = $this->records->create(
            $parsed->getConsentId(),
            $storeId,
            $parsed->getPolicyHash(),
            $parsed->getRevision(),
            $parsed->getMethod(),
            $state->getGrantedCodes(),
            $parsed->getDecidedAt(),
            $now,
            $fingerprint->getUserAgent(),
            $parsed->getReplacesId(),
            $fingerprint->getIp(),
            $this->activity->isTestRequest(),
            $parsed->getPage(),
            $parsed->getSource()
        );
        $stored = $this->recordStore->insertOrFind($candidate);
        $record = $stored->getRecord();
        if (!$stored->isCreated() && !$candidate->sameDecisionAs($record)) {
            $this->refusals->conflict();
        }

        if ($stored->isCreated()) {
            $this->events->dispatch(self::EVENT_RECORDED, ['record' => $record]);
        }

        $this->cookieIssuer->reissue($storeId, $state, $policy->getLifetime());

        return $this->receipts->create($record->getConsentId(), $record->getRecordedAt());
    }

    /**
     * Count the call for the caller, then for the store; refuse once either is over its limit
     *
     * @param int $storeId
     * @param ClientFingerprint $fingerprint
     * @return void
     */
    private function throttle(int $storeId, ClientFingerprint $fingerprint): void
    {
        $admitted = $this->clientThrottle->admit(
            self::CLIENT_BUCKET,
            self::STORE_BUCKET,
            $fingerprint,
            $storeId,
            $this->recordSettings->getClientLimitPerMinute($storeId),
            $this->recordSettings->getStoreLimitPerMinute($storeId)
        );
        if (!$admitted) {
            $this->refusals->throttled();
        }
    }

    /**
     * Decide again under the snapshot's policy; refuse a decision that is not the one it yields
     *
     * @param PolicyInterface $policy
     * @param ParsedDecision $parsed
     * @param int $now
     * @return ConsentStateInterface
     */
    private function redecide(PolicyInterface $policy, ParsedDecision $parsed, int $now): ConsentStateInterface
    {
        if ($parsed->getRevision() !== $policy->getRevision()) {
            $this->refusals->invalidField(DecisionField::Revision);
        }

        $decidedAt = $parsed->getDecidedAt();
        if ($decidedAt > $now + self::CLOCK_SKEW || $now - $decidedAt >= $policy->getLifetime()) {
            $this->refusals->invalidField(DecisionField::DecidedAt);
        }

        try {
            $state = $this->decisions->decide(
                $policy,
                $parsed->getMethod(),
                $parsed->getCodes(),
                $parsed->getConsentId(),
                $decidedAt
            );
        } catch (InvalidDecisionException $e) {
            $this->refusals->invalidField($this->fieldOf($e->getReason()));
        }

        $granted = $state->getGrantedCodes();
        $sent = $parsed->getCodes();
        sort($granted);
        sort($sent);
        if ($granted !== $sent) {
            $this->refusals->invalidField(DecisionField::Codes);
        }

        return $state;
    }

    /**
     * The field a refused decision points at
     *
     * @param InvalidDecisionReason $reason
     * @return DecisionField
     */
    private function fieldOf(InvalidDecisionReason $reason): DecisionField
    {
        return match ($reason) {
            InvalidDecisionReason::InvalidId => DecisionField::ConsentId,
            InvalidDecisionReason::InvalidTime => DecisionField::DecidedAt,
            InvalidDecisionReason::InvalidRevision => DecisionField::Revision,
            InvalidDecisionReason::InvalidCode, InvalidDecisionReason::UnknownCode => DecisionField::Codes,
        };
    }
}
