<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\RuleHitReportInterface;
use Hryvinskyi\CookieConsent\Model\Client\ClientFingerprintInterface;
use Hryvinskyi\CookieConsent\Model\Client\ClientThrottleInterface;
use Hryvinskyi\CookieConsent\Model\Config\BrowserReportSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Config\RuleHitSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;

/**
 * Takes a browser's rule hit report in four steps, in this order; a refusal ends the call and nothing after it
 * happens
 *
 * 1. Consent is managed on the request's store (the admin store never is), some sessions report, and the request is
 *    no test request; otherwise the report is answered as taken and nothing else happens. A browser in test mode
 *    sends nothing, but the server does not rely on that: a storefront check drives every page with one browser,
 *    which would otherwise count as every visitor, so a test request's hits are never counted.
 * 2. The hits are a list of at most 20 entries, each a rule id, one space and an address.
 * 3. The caller, then the store as a whole, is within its limit of hit reports a minute. The windows are this
 *    endpoint's own, apart from the decisions', the observations' and the visits', so a flood of hit reports cannot
 *    use up the room another report needs.
 * 4. The report is counted, weighed by the sample read when it arrived — the caller never says what it weighs.
 *
 * Nothing the caller sent is logged here.
 */
class RuleHitReport implements RuleHitReportInterface
{
    public const CLIENT_BUCKET = 'rule_hit_client';
    public const STORE_BUCKET = 'rule_hit_store';

    private const ADMIN_STORE_ID = 0;

    /**
     * @param CurrentStoreInterface $currentStore
     * @param ConsentActivityInterface $activity
     * @param BrowserReportSettingsInterface $reportSettings
     * @param RuleHitSettingsInterface $hitSettings
     * @param ClientFingerprintInterface $fingerprints
     * @param ClientThrottleInterface $clientThrottle
     * @param HitEntries $entries
     * @param HitRefusalsInterface $refusals
     * @param HitCounterInterface $counter
     */
    public function __construct(
        private readonly CurrentStoreInterface $currentStore,
        private readonly ConsentActivityInterface $activity,
        private readonly BrowserReportSettingsInterface $reportSettings,
        private readonly RuleHitSettingsInterface $hitSettings,
        private readonly ClientFingerprintInterface $fingerprints,
        private readonly ClientThrottleInterface $clientThrottle,
        private readonly HitEntries $entries,
        private readonly HitRefusalsInterface $refusals,
        private readonly HitCounterInterface $counter
    ) {
    }

    /**
     * Report which stored rules held something back in the browser's session
     *
     * @param array<mixed> $hits
     * @param string $path
     * @param bool $first
     * @return bool
     */
    public function report(array $hits, string $path, bool $first = false): bool
    {
        $storeId = $this->currentStore->id();
        if ($storeId === self::ADMIN_STORE_ID || !$this->activity->isActive($storeId)) {
            return true;
        }
        $sample = $this->reportSettings->getSample();
        if (!($sample > 0.0) || $this->activity->isTestRequest()) {
            return true;
        }

        $checked = $this->entries->parse($hits) ?? $this->refusals->invalidHits();

        $this->throttle($storeId);

        $this->counter->count($storeId, $checked, $path, $first, $sample);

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
            $this->hitSettings->getClientLimitPerMinute(),
            $this->hitSettings->getStoreLimitPerMinute()
        );
        if (!$admitted) {
            $this->refusals->throttled();
        }
    }
}
