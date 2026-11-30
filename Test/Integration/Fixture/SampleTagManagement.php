<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Fixture;

use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;
use Hryvinskyi\CookieConsent\Api\TagManagementFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TagManagementSourceInterface;

/**
 * A module that loads the tags of `tags.example.net` itself on every store view, as a test registers it
 */
class SampleTagManagement implements TagManagementSourceInterface
{
    public const LABEL = 'Sample Tag Manager';

    /**
     * @param TagManagementFactoryInterface $managements
     */
    public function __construct(private readonly TagManagementFactoryInterface $managements)
    {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): ?TagManagementInterface
    {
        return $this->managements->create(['tags.example.net'], self::LABEL, 'Its tags load through that module.');
    }
}
