<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\ClientAddress\Api\IpAnonymiserInterface;
use Hryvinskyi\CookieConsent\Api\ConsentStateFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionException;
use Hryvinskyi\CookieConsent\Model\Client\UserAgentText;
use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotHash;

/**
 * A consent record, refused at construction unless every field is one the record may hold
 *
 * The decision it proves — consent id, revision, decided time, method, granted codes — is built as a decided
 * consent state, so the rules on those have one owner and a record holds exactly what the consent cookie can
 * spell; that state refuses first, with its own reason. Then, in this order: the replaced consent, the store id,
 * the policy hash, the server's time, the address (only an address the anonymiser would answer with itself), the
 * user agent (only text the user-agent cleaner would leave as it is) and the page (empty, or a bare path).
 *
 * The values a record may lack come last with their defaults — no replaced consent, no address, not a test, no
 * page, an unknown source — so that a record without them is created by leaving their keys out.
 * The source defaults to null for that reason only, and reads as unknown.
 */
class ConsentRecord implements ConsentRecordInterface
{
    private const MAX_STORE_ID = 65535;
    private const MAX_RECORDED_AT = 2147483647;

    /**
     * @var ConsentStateInterface the decision, valid as the consent cookie holds one
     */
    private readonly ConsentStateInterface $decision;

    /**
     * @param ConsentStateFactoryInterface $states
     * @param ConsentIdGrammar $consentIds
     * @param SnapshotHash $hashes
     * @param IpAnonymiserInterface $anonymiser
     * @param UserAgentText $userAgentText
     * @param PagePath $pagePaths
     * @param string $consentId
     * @param int $storeId
     * @param string $policyHash
     * @param int $revision
     * @param DecisionMethod $method
     * @param list<string> $grantedCodes
     * @param int $decidedAt unix seconds
     * @param int $recordedAt unix seconds
     * @param string $userAgent
     * @param string|null $replacesId
     * @param string|null $ip
     * @param bool $test whether the decision was made in test mode
     * @param string $page the path of the page the decision was made on, or empty
     * @param DecisionSource|null $source where on the storefront it was made; null reads as unknown
     * @throws InvalidDecisionException
     * @throws InvalidRecordException
     */
    public function __construct(
        ConsentStateFactoryInterface $states,
        ConsentIdGrammar $consentIds,
        SnapshotHash $hashes,
        IpAnonymiserInterface $anonymiser,
        UserAgentText $userAgentText,
        PagePath $pagePaths,
        string $consentId,
        private readonly int $storeId,
        private readonly string $policyHash,
        int $revision,
        DecisionMethod $method,
        array $grantedCodes,
        int $decidedAt,
        private readonly int $recordedAt,
        private readonly string $userAgent = '',
        private readonly ?string $replacesId = null,
        private readonly ?string $ip = null,
        private readonly bool $test = false,
        private readonly string $page = '',
        private readonly ?DecisionSource $source = null
    ) {
        $this->decision = $states->decided($consentId, $revision, $decidedAt, $method, $grantedCodes);
        if ($replacesId !== null && !$consentIds->isValid($replacesId)) {
            throw new InvalidRecordException(InvalidRecordReason::ReplacesId);
        }
        if ($storeId < 0 || $storeId > self::MAX_STORE_ID) {
            throw new InvalidRecordException(InvalidRecordReason::StoreId);
        }
        if (!$hashes->isValid($policyHash)) {
            throw new InvalidRecordException(InvalidRecordReason::PolicyHash);
        }
        if ($recordedAt < 1 || $recordedAt > self::MAX_RECORDED_AT) {
            throw new InvalidRecordException(InvalidRecordReason::RecordedAt);
        }
        if ($ip !== null && !$anonymiser->isAnonymised($ip)) {
            throw new InvalidRecordException(InvalidRecordReason::Ip);
        }
        if (!$userAgentText->isClean($userAgent)) {
            throw new InvalidRecordException(InvalidRecordReason::UserAgent);
        }
        if ($page !== '' && !$pagePaths->isValid($page)) {
            throw new InvalidRecordException(InvalidRecordReason::Page);
        }
    }

    /**
     * @inheritDoc
     */
    public function getConsentId(): string
    {
        return (string) $this->decision->getId();
    }

    /**
     * @inheritDoc
     */
    public function getReplacesId(): ?string
    {
        return $this->replacesId;
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getPolicyHash(): string
    {
        return $this->policyHash;
    }

    /**
     * @inheritDoc
     */
    public function getRevision(): int
    {
        return (int) $this->decision->getRevision();
    }

    /**
     * @inheritDoc
     */
    public function getMethod(): DecisionMethod
    {
        return $this->decision->getMethod() ?? throw new \LogicException('A decided consent state has a method.');
    }

    /**
     * @inheritDoc
     */
    public function getGrantedCodes(): array
    {
        return $this->decision->getGrantedCodes();
    }

    /**
     * @inheritDoc
     */
    public function getDecidedAt(): int
    {
        return (int) $this->decision->getDecidedAt();
    }

    /**
     * @inheritDoc
     */
    public function getRecordedAt(): int
    {
        return $this->recordedAt;
    }

    /**
     * @inheritDoc
     */
    public function getIp(): ?string
    {
        return $this->ip;
    }

    /**
     * @inheritDoc
     */
    public function getUserAgent(): string
    {
        return $this->userAgent;
    }

    /**
     * @inheritDoc
     */
    public function isTest(): bool
    {
        return $this->test;
    }

    /**
     * @inheritDoc
     */
    public function getSource(): DecisionSource
    {
        return $this->source ?? DecisionSource::Unknown;
    }

    /**
     * @inheritDoc
     */
    public function getPage(): string
    {
        return $this->page;
    }

    /**
     * @inheritDoc
     */
    public function sameDecisionAs(ConsentRecordInterface $other): bool
    {
        return $this->getConsentId() === $other->getConsentId()
            && $this->storeId === $other->getStoreId()
            && $this->policyHash === $other->getPolicyHash()
            && $this->getRevision() === $other->getRevision()
            && $this->getMethod() === $other->getMethod()
            && $this->getGrantedCodes() === $other->getGrantedCodes()
            && $this->getDecidedAt() === $other->getDecidedAt()
            && $this->replacesId === $other->getReplacesId();
    }
}
