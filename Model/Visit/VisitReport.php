<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Visit;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\Data\VisitKind;
use Hryvinskyi\CookieConsent\Api\VisitReportInterface;
use Hryvinskyi\CookieConsent\Model\Client\ClientFingerprintInterface;
use Hryvinskyi\CookieConsent\Model\Client\ClientThrottleInterface;
use Hryvinskyi\CookieConsent\Model\Config\BrowserReportSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Hryvinskyi\CookieConsent\Model\Statistics\SampleWeight;
use Psr\Clock\ClockInterface;

/**
 * Takes a browser's visit report in four steps, in this order; a refusal ends the call and nothing after it happens
 *
 * 1. Consent is managed on the request's store (the admin store never is), visits are counted, some sessions report
 *    and the request is no test request; otherwise the report is answered as taken and nothing else happens. A
 *    browser in test mode sends nothing, but the server does not rely on that: a test visit is never counted.
 * 2. The kind is a visit kind.
 * 3. The caller, then the store as a whole, is within its limit of visit reports a minute. The windows are this
 *    endpoint's own, apart from the decisions' and the observations', so a flood of visit reports cannot use up the
 *    room a decision or an observation needs.
 * 4. Today's (UTC) count of the store and kind grows by the weight of a report: the visits the sample stands for,
 *    `max(1, round(1 / sample))`, read from the setting when the report arrives — the caller never says what its
 *    report weighs.
 *
 * Nothing the caller sent is logged, and nothing finer than the day is kept.
 */
class VisitReport implements VisitReportInterface
{
    public const CLIENT_BUCKET = 'visit_client';
    public const STORE_BUCKET = 'visit_store';

    private const ADMIN_STORE_ID = 0;

    /**
     * @param CurrentStoreInterface $currentStore
     * @param ConsentActivityInterface $activity
     * @param VisitSettingsInterface $visitSettings
     * @param BrowserReportSettingsInterface $reportSettings
     * @param ClientFingerprintInterface $fingerprints
     * @param ClientThrottleInterface $clientThrottle
     * @param ClockInterface $clock
     * @param VisitLedgerInterface $ledger
     * @param VisitRefusalsInterface $refusals
     * @param SampleWeight $weights
     */
    public function __construct(
        private readonly CurrentStoreInterface $currentStore,
        private readonly ConsentActivityInterface $activity,
        private readonly VisitSettingsInterface $visitSettings,
        private readonly BrowserReportSettingsInterface $reportSettings,
        private readonly ClientFingerprintInterface $fingerprints,
        private readonly ClientThrottleInterface $clientThrottle,
        private readonly ClockInterface $clock,
        private readonly VisitLedgerInterface $ledger,
        private readonly VisitRefusalsInterface $refusals,
        private readonly SampleWeight $weights
    ) {
    }

    /**
     * Report that a visit began
     *
     * @param string $kind
     * @return bool
     */
    public function report(string $kind): bool
    {
        $storeId = $this->currentStore->id();
        $sample = $this->reportSettings->getSample();
        if ($storeId === self::ADMIN_STORE_ID
            || !$this->visitSettings->isCounting()
            || !($sample > 0.0)
            || $this->activity->isTestRequest()
            || !$this->activity->isActive($storeId)
        ) {
            return true;
        }

        $visitKind = VisitKind::tryFrom($kind) ?? $this->refusals->invalidKind();

        $this->throttle($storeId);

        $this->ledger->add(
            gmdate('Y-m-d', $this->clock->now()->getTimestamp()),
            $storeId,
            $visitKind,
            $this->weights->weight($sample)
        );

        return true;
    }

    /**
     * Count the report for the caller, then for the store; refuse once either is over its limit
     *
     * @param int $storeId
     * @return void
     */
    private function throttle(int $storeId): void
    {
        $admitted = $this->clientThrottle->admit(
            self::CLIENT_BUCKET,
            self::STORE_BUCKET,
            $this->fingerprints->current(),
            $storeId,
            $this->visitSettings->getClientLimitPerMinute(),
            $this->visitSettings->getStoreLimitPerMinute()
        );
        if (!$admitted) {
            $this->refusals->throttled();
        }
    }
}
