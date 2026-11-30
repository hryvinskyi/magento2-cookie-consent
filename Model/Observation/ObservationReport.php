<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\ObservationReportInterface;
use Hryvinskyi\CookieConsent\Model\Client\ClientFingerprintInterface;
use Hryvinskyi\CookieConsent\Model\Client\ClientThrottleInterface;
use Hryvinskyi\CookieConsent\Model\Config\BrowserReportSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Report\ReportField;
use Hryvinskyi\CookieConsent\Model\Observation\Report\ReportRefusalsInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;

/**
 * Takes a browser's report in five steps, in this order; a refusal ends the call and nothing after it happens
 *
 * 1. Consent is managed on the request's store for the request (the admin store never is; a test request counts as
 *    managed, and its names are real names on the store) and the inbox takes sightings from it;
 *    otherwise the report is answered as taken and nothing else happens, so a browser learns nothing from the
 *    answer.
 * 2. The storage is a storage kind, and the names are a list of at most 50 texts.
 * 3. The caller, then the store as a whole, is within its limit of reports a minute. The windows are this
 *    endpoint's own, apart from the decisions' windows, so a flood of reports cannot use up the room a visitor's
 *    decision needs.
 * 4. The names go to the inbox as a browser's sighting, always: no argument, header or setting can make a caller's
 *    word count as what the server saw itself. The inbox judges the names, the path and the initiator by its own
 *    rules and drops what it cannot keep.
 * 5. The report is counted for how widely each name the inbox holds as waiting is seen, under the consent state the
 *    browser names — unknown when it names none, or one the server does not know — and the session once when this
 *    is its first report. The counter decides what it counts: a test request's names reached the inbox, but its
 *    report counts nothing.
 *
 * Nothing the caller sent is logged here.
 */
class ObservationReport implements ObservationReportInterface
{
    public const CLIENT_BUCKET = 'observation_client';
    public const STORE_BUCKET = 'observation_store';

    private const ADMIN_STORE_ID = 0;

    /**
     * @param CurrentStoreInterface $currentStore
     * @param ConsentActivityInterface $activity
     * @param ObservationSettingsInterface $observationSettings
     * @param BrowserReportSettingsInterface $reportSettings
     * @param ClientFingerprintInterface $fingerprints
     * @param ClientThrottleInterface $clientThrottle
     * @param ObservationReporterInterface $reporter
     * @param ReportRefusalsInterface $refusals
     * @param SightingCounterInterface $counter
     * @param SightingStates $states
     */
    public function __construct(
        private readonly CurrentStoreInterface $currentStore,
        private readonly ConsentActivityInterface $activity,
        private readonly ObservationSettingsInterface $observationSettings,
        private readonly BrowserReportSettingsInterface $reportSettings,
        private readonly ClientFingerprintInterface $fingerprints,
        private readonly ClientThrottleInterface $clientThrottle,
        private readonly ObservationReporterInterface $reporter,
        private readonly ReportRefusalsInterface $refusals,
        private readonly SightingCounterInterface $counter,
        private readonly SightingStates $states
    ) {
    }

    /**
     * Report storage names a browser found that no declared tracker matches
     *
     * @param array<mixed> $names
     * @param string $storage
     * @param string $path
     * @param string $initiator
     * @param string $state
     * @param bool $first
     * @return bool
     */
    public function report(
        array $names,
        string $storage,
        string $path,
        string $initiator = '',
        string $state = '',
        bool $first = false
    ): bool {
        $storeId = $this->currentStore->id();
        if ($storeId === self::ADMIN_STORE_ID
            || !$this->activity->isActive($storeId)
            || !$this->observationSettings->isEnabled($storeId)
        ) {
            return true;
        }

        $kind = StorageKind::tryFrom($storage) ?? $this->refusals->invalidField(ReportField::Storage);
        $checked = $this->names($names);

        $this->throttle($storeId);

        $this->reporter->report($storeId, $checked, $kind, Evidence::Browser, $path, $initiator);
        $this->counter->count($storeId, $checked, $kind, $path, $this->states->parse($state), $first);

        return true;
    }

    /**
     * The names as a list of texts; refuses anything else, and more than a report may carry
     *
     * @param array<mixed> $names
     * @return list<string>
     */
    private function names(array $names): array
    {
        if (count($names) > self::MAX_NAMES || !array_is_list($names)) {
            $this->refusals->invalidField(ReportField::Names);
        }

        $checked = [];
        foreach ($names as $name) {
            if (!is_string($name)) {
                $this->refusals->invalidField(ReportField::Names);
            }
            $checked[] = $name;
        }

        return $checked;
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
            $this->reportSettings->getClientLimitPerMinute(),
            $this->reportSettings->getStoreLimitPerMinute()
        );
        if (!$admitted) {
            $this->refusals->throttled();
        }
    }
}
