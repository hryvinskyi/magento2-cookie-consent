<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\ConsentSettingsInterface;
use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Config\BrowserReportSettingsInterface;

/**
 * The rule hit reporter: the part that tells the server which of the merchant's own blocking rules held something
 * back in a browser session, one hit per rule per sampled session
 *
 * On the page while the module is on for the store, some sessions report and the store's rule set holds at least one
 * of the merchant's stored rules: a contributed rule carries no id, so it can never be reported. Its slice is exactly
 * `{"sample": <the share of sessions that report, from 0 to 1>, "endpoint": <the store's REST address of the rule
 * hits route>}`, read from the settings and the store alone, so the page the cache shares is the same for every
 * visitor. The sample is the observation sample: every count browsers report rests on one sample.
 */
class RuleHitsPart implements RuntimePartInterface
{
    public const CODE = 'rule-hits';
    public const FILE_ID = 'Hryvinskyi_CookieConsent::js/runtime/rule-hits.js';

    /** The rule hits route as the web API declares it */
    public const ROUTE = 'V1/cookie-consent/rule-hits';

    private const SAMPLE = 'sample';
    private const ENDPOINT = 'endpoint';

    /**
     * @param ConsentSettingsInterface $consentSettings
     * @param BrowserReportSettingsInterface $reportSettings
     * @param StoreRuleSetInterface $rules
     * @param StoreRestAddressInterface $addresses
     */
    public function __construct(
        private readonly ConsentSettingsInterface $consentSettings,
        private readonly BrowserReportSettingsInterface $reportSettings,
        private readonly StoreRuleSetInterface $rules,
        private readonly StoreRestAddressInterface $addresses
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getFileId(): string
    {
        return self::FILE_ID;
    }

    /**
     * Whether the module is on for the store, some sessions report and the store has a stored rule in force
     *
     * The rules are read last, and only when the settings leave the part on.
     *
     * @param int $storeId
     * @return bool
     * @throws \Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException the store's rules cannot be read
     */
    public function isActive(int $storeId): bool
    {
        return $this->consentSettings->isEnabled($storeId)
            && $this->reportSettings->getSample() > 0.0
            && $this->hasStoredRule($storeId);
    }

    /**
     * The share of sessions that report, and where they report to
     *
     * @param int $storeId
     * @return array{sample: float, endpoint: string}
     */
    public function config(int $storeId): array
    {
        return [
            self::SAMPLE => $this->reportSettings->getSample(),
            self::ENDPOINT => $this->addresses->forRoute($storeId, self::ROUTE),
        ];
    }

    /**
     * Whether one of the store's rules in force is a merchant's stored rule
     *
     * @param int $storeId
     * @return bool
     * @throws \Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException
     */
    private function hasStoredRule(int $storeId): bool
    {
        foreach ($this->rules->rulesForStore($storeId) as $rule) {
            if ($rule->getRuleId() !== null) {
                return true;
            }
        }

        return false;
    }
}
