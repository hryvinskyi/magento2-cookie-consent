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
use Hryvinskyi\CookieConsent\Model\Config\BrowserReportSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Config\VisitSettingsInterface;

/**
 * The visit reporter: the part that tells the server, once per browser session, that a visit began and of which kind
 *
 * On the page while the module is on for the store, visits are counted and some sessions report. Its slice is
 * exactly `{"sample": <the share of sessions that report, from 0 to 1>, "endpoint": <the store's REST address of
 * the visits route>}`, read from the settings and the store alone, so the page the cache shares is the same for every
 * visitor. The sample is the observation sample: every count browsers report rests on one sample.
 */
class VisitsPart implements RuntimePartInterface
{
    public const CODE = 'visits';
    public const FILE_ID = 'Hryvinskyi_CookieConsent::js/runtime/visits.js';

    /** The visits route as the web API declares it */
    public const ROUTE = 'V1/cookie-consent/visits';

    private const SAMPLE = 'sample';
    private const ENDPOINT = 'endpoint';

    /**
     * @param ConsentSettingsInterface $consentSettings
     * @param VisitSettingsInterface $visitSettings
     * @param BrowserReportSettingsInterface $reportSettings
     * @param StoreRestAddressInterface $addresses
     */
    public function __construct(
        private readonly ConsentSettingsInterface $consentSettings,
        private readonly VisitSettingsInterface $visitSettings,
        private readonly BrowserReportSettingsInterface $reportSettings,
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
     * Whether the module is on for the store, visits are counted and some sessions report
     *
     * @param int $storeId
     * @return bool
     */
    public function isActive(int $storeId): bool
    {
        return $this->visitSettings->isCounting()
            && $this->reportSettings->getSample() > 0.0
            && $this->consentSettings->isEnabled($storeId);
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
}
