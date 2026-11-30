<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Hryvinskyi\CookieConsent\Model\Config\BrowserReportSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettingsInterface;

/**
 * The observer: the part that tells the server which storage names in the page no declared tracker matches
 *
 * On the page while the inbox takes sightings from the store and browser reporting is not switched off by a sample
 * of 0. Its slice is exactly `{"sample": <the share of sessions that report, from 0 to 1>}`, read from the settings
 * alone, so the page the cache shares is the same for every visitor. It tells known names from unknown ones with
 * the matcher the runtime builds from the `pattern` library's slice, so it is one of that library's users.
 */
class ObserverPart implements RuntimePartInterface
{
    public const CODE = 'observer';
    public const FILE_ID = 'Hryvinskyi_CookieConsent::js/runtime/observer.js';

    private const SAMPLE = 'sample';

    /**
     * @param ObservationSettingsInterface $observations
     * @param BrowserReportSettingsInterface $reports
     */
    public function __construct(
        private readonly ObservationSettingsInterface $observations,
        private readonly BrowserReportSettingsInterface $reports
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
     * Whether the inbox takes sightings from the store and some sessions report
     *
     * @param int $storeId
     * @return bool
     */
    public function isActive(int $storeId): bool
    {
        return $this->observations->isEnabled($storeId) && $this->reports->getSample() > 0.0;
    }

    /**
     * The share of sessions that report
     *
     * @param int $storeId
     * @return array{sample: float}
     */
    public function config(int $storeId): array
    {
        return [self::SAMPLE => $this->reports->getSample()];
    }
}
