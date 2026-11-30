<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Catalog\Fixture;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\KnownTrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\KnownTrackerSourceInterface;

/**
 * A catalogue another module could contribute: two entries for categories the installation has, and one for a
 * category no installation has
 */
class ContributedTrackerSource implements KnownTrackerSourceInterface
{
    public const CODE = 'cc_test_catalog';
    public const ORPHAN_CATEGORY = 'cc_test_no_such_category';

    /**
     * @param KnownTrackerFactoryInterface $factory
     */
    public function __construct(private readonly KnownTrackerFactoryInterface $factory)
    {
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
    public function getLabel(): string
    {
        return 'Test catalogue';
    }

    /**
     * @inheritDoc
     */
    public function trackers(): array
    {
        return [
            $this->factory->create(
                '_cc_test_known_*',
                StorageKind::Cookie,
                'statistics',
                'Test vendor',
                'https://vendor.example/privacy',
                'Counts visits.',
                '1 year',
                false
            ),
            $this->factory->create(
                '_cc_test_known_store',
                StorageKind::LocalStorage,
                'marketing',
                'Test vendor',
                '',
                'Remembers an advertisement.',
                'Persistent',
                false
            ),
            $this->factory->create(
                '_cc_test_known_orphan',
                StorageKind::Cookie,
                self::ORPHAN_CATEGORY,
                'Test vendor',
                '',
                'Has no category to go to.',
                'Session',
                false
            ),
        ];
    }
}
