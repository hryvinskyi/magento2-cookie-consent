<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Fixture;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\KnownTrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\KnownTrackerSourceInterface;

/**
 * A catalogue of two neutral cookies a test declares through the setup wizard, named with the prefix given so the
 * test removes what it declared
 */
class SampleKnownTrackers implements KnownTrackerSourceInterface
{
    /**
     * @param KnownTrackerFactoryInterface $entries
     * @param string $prefix
     */
    public function __construct(
        private readonly KnownTrackerFactoryInterface $entries,
        private readonly string $prefix = '_cc_obs_test_wiz_'
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return 'sample';
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return 'Sample';
    }

    /**
     * @inheritDoc
     */
    public function trackers(): array
    {
        return [
            $this->entries->create(
                $this->prefix . 'track_ses',
                StorageKind::Cookie,
                'statistics',
                'Sample Analytics',
                '',
                'Keeps the state of a visit.',
                '1 day',
                false
            ),
            $this->entries->create(
                $this->prefix . 'ads_click',
                StorageKind::Cookie,
                'marketing',
                'Sample Ads',
                '',
                'Links ad clicks to later purchases.',
                '3 months',
                false
            ),
        ];
    }
}
