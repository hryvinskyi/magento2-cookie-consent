<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\CookieConsent\Api\ConsentRecordDetailInterface;
use Hryvinskyi\CookieConsent\Api\ConsentRecordHistoryInterface;
use Hryvinskyi\CookieConsent\Api\ConsentRecordRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\AskAgain;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordCategoryStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordDetailInterface;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Hryvinskyi\CookieConsent\Api\RevisionDateInterface;
use Hryvinskyi\CookieConsent\Model\Config\RecordRetentionInterface;
use Hryvinskyi\CookieConsent\Model\Record\Detail\RecordDetailFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Record\Detail\ShownWording;

/**
 * Describes a record from what it names: its snapshot, its revision, the retention and its consent id's history
 *
 * The categories and the lifetime come from the snapshot's policy, so they are what the visitor was shown, not what
 * the store says today. When the visitor is asked again follows from the method: a withdrawal asks on the next
 * visit, a privacy signal never asks while it is sent, and every other decision asks when it expires — its decided
 * time plus the lifetime its snapshot held, unknown when that snapshot no longer reads back. The record is deleted
 * the retention days after the server recorded it.
 */
class RecordDetail implements ConsentRecordDetailInterface
{
    private const DAY = 86400;

    /**
     * @param ConsentRecordRepositoryInterface $records
     * @param PolicySnapshotStoreInterface $snapshots
     * @param RevisionDateInterface $revisionDates
     * @param RecordRetentionInterface $retention
     * @param ConsentRecordHistoryInterface $history
     * @param ShownWording $shownWording
     * @param RecordDetailFactoryInterface $details
     */
    public function __construct(
        private readonly ConsentRecordRepositoryInterface $records,
        private readonly PolicySnapshotStoreInterface $snapshots,
        private readonly RevisionDateInterface $revisionDates,
        private readonly RecordRetentionInterface $retention,
        private readonly ConsentRecordHistoryInterface $history,
        private readonly ShownWording $shownWording,
        private readonly RecordDetailFactoryInterface $details
    ) {
    }

    /**
     * @inheritDoc
     */
    public function describe(string $consentId): RecordDetailInterface
    {
        $consentId = strtolower($consentId);
        $record = $this->records->getByConsentId($consentId);
        $storeId = $record->getStoreId();
        $hash = $record->getPolicyHash();
        $policy = $this->snapshots->policyFor($storeId, $hash);
        $askAgain = $this->askAgain($record->getMethod(), $policy);

        return $this->details->detail(
            $record,
            $policy !== null,
            $policy === null ? [] : $this->categories($policy, $record),
            $this->revisionDates->raisedAt($record->getRevision())?->getTimestamp(),
            $askAgain,
            $askAgain === AskAgain::At && $policy !== null ? $record->getDecidedAt() + $policy->getLifetime() : null,
            $record->getRecordedAt() + $this->retention->getRetentionDays() * self::DAY,
            $this->shownWording->of($this->snapshots->find($storeId, $hash), $record->getMethod()),
            $this->history->chainOf($consentId)
        );
    }

    /**
     * When a visitor who decided by the method is asked again, as a kind
     *
     * @param DecisionMethod $method
     * @param PolicyInterface|null $policy the snapshot's policy, null when it does not read back
     * @return AskAgain
     */
    private function askAgain(DecisionMethod $method, ?PolicyInterface $policy): AskAgain
    {
        $kind = match ($method) {
            DecisionMethod::Withdraw => AskAgain::NextVisit,
            DecisionMethod::PrivacySignal => AskAgain::WhileSignal,
            DecisionMethod::AcceptAll, DecisionMethod::RejectAll, DecisionMethod::Custom => AskAgain::At,
        };

        return $kind === AskAgain::At && $policy === null ? AskAgain::Unknown : $kind;
    }

    /**
     * The policy's categories in display order, each allowed or not by the record
     *
     * @param PolicyInterface $policy
     * @param ConsentRecordInterface $record
     * @return list<RecordCategoryStateInterface>
     */
    private function categories(PolicyInterface $policy, ConsentRecordInterface $record): array
    {
        $granted = array_flip($record->getGrantedCodes());
        $categories = [];
        foreach ($policy->getCategories() as $category) {
            $categories[] = $this->details->category(
                $category->getCode(),
                $category->getName(),
                $category->getDescription(),
                $category->isEssential(),
                isset($granted[$category->getCode()])
            );
        }

        return $categories;
    }
}
