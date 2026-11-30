<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check\Verdict;

use Hryvinskyi\CookieConsent\Api\ConsentRecordRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Check\CheckPlan;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;
use Hryvinskyi\CookieConsent\Model\Check\StorefrontInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The choice is recorded: a record is stored under the consent id of the last decision the agent made, it is marked
 * as a test, and it holds the store's current revision and the run's store view
 *
 * The decision is the one "Accept all" made, or the one "Reject all" made when the run never got to accept. Facts:
 * `consent_id`, `receipt` (whether the browser saw its receipt acknowledged) and, for a stored record, `revision`,
 * `store` (its store view's code) and `test`; when it fails, `problems` lists what is wrong: `missing` (no record),
 * `not_test`, `revision` (with `expected_revision`), `store`, or `policy` when the store's current revision cannot be
 * read. Not run before the agent made a decision.
 *
 * @phpstan-import-type CheckObservation from CheckRun
 */
class RecordVerdict implements CheckVerdictInterface
{
    public const MISSING = 'missing';
    public const NOT_TEST = 'not_test';
    public const REVISION = 'revision';
    public const STORE = 'store';
    public const POLICY = 'policy';

    /**
     * @param CheckResults $results
     * @param ConsentRecordRepositoryInterface $records
     * @param StorefrontPolicyInterface $policies
     * @param StorefrontInterface $storefront
     */
    public function __construct(
        private readonly CheckResults $results,
        private readonly ConsentRecordRepositoryInterface $records,
        private readonly StorefrontPolicyInterface $policies,
        private readonly StorefrontInterface $storefront
    ) {
    }

    /**
     * @inheritDoc
     */
    public function judge(CheckRun $run): array
    {
        $decision = $this->lastDecision($run);
        if ($decision === null) {
            return $this->results->notRun();
        }
        $consentId = $decision['consent']['id'];
        $facts = ['consent_id' => $consentId, 'receipt' => $decision['receipt']];
        try {
            $record = $this->records->getByConsentId($consentId);
        } catch (NoSuchEntityException) {
            return $this->results->failed([...$facts, 'problems' => [self::MISSING]]);
        }
        $facts = [
            ...$facts,
            'revision' => $record->getRevision(),
            'store' => $this->storefront->code($record->getStoreId()),
            'test' => $record->isTest(),
        ];
        $problems = [];
        if (!$record->isTest()) {
            $problems[] = self::NOT_TEST;
        }
        try {
            $expected = $this->policies->forStore($run->getStoreId())->getRevision();
            if ($record->getRevision() !== $expected) {
                $problems[] = self::REVISION;
                $facts['expected_revision'] = $expected;
            }
        } catch (PolicyUnavailableException) {
            $problems[] = self::POLICY;
        }
        if ($record->getStoreId() !== $run->getStoreId()) {
            $problems[] = self::STORE;
        }

        return $problems === []
            ? $this->results->passed($facts)
            : $this->results->failed([...$facts, 'problems' => $problems]);
    }

    /**
     * The last report of "Accept all", else of "Reject all", that carries a consent id
     *
     * @param CheckRun $run
     * @return CheckObservation|null
     */
    private function lastDecision(CheckRun $run): ?array
    {
        foreach ([CheckPlan::ACCEPT, CheckPlan::REJECT] as $stage) {
            foreach (array_reverse($run->reportsOf($stage)) as $report) {
                if ($report['consent']['id'] !== '') {
                    return $report;
                }
            }
        }

        return null;
    }
}
