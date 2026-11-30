<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record;

use Hryvinskyi\CookieConsent\Api\RecordKeepingInterface;
use Hryvinskyi\CookieConsent\Model\Category\StoreIdsInterface;
use Hryvinskyi\CookieConsent\Model\Config\RecordRetentionInterface;
use Hryvinskyi\CookieConsent\Model\Config\RecordSettingsInterface;

/**
 * States what a record keeps from the record settings, as they read now
 *
 * For every store view together, the address modes of the store views are compared, the admin store left out: it
 * records nothing.
 */
class RecordKeeping implements RecordKeepingInterface
{
    private const ADMIN_STORE_ID = 0;

    /**
     * @param RecordRetentionInterface $retention
     * @param RecordSettingsInterface $settings
     * @param StoreIdsInterface $storeIds
     */
    public function __construct(
        private readonly RecordRetentionInterface $retention,
        private readonly RecordSettingsInterface $settings,
        private readonly StoreIdsInterface $storeIds
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getRetentionDays(): int
    {
        return $this->retention->getRetentionDays();
    }

    /**
     * @inheritDoc
     */
    public function getAddressMode(?int $storeId): ?string
    {
        if ($storeId !== null) {
            return $this->settings->getAddressMode($storeId)->value;
        }

        $modes = [];
        foreach ($this->storeIds->all() as $id) {
            if ($id !== self::ADMIN_STORE_ID) {
                $modes[$this->settings->getAddressMode($id)->value] = true;
            }
        }

        return count($modes) === 1 ? (string) array_key_first($modes) : null;
    }

    /**
     * @inheritDoc
     */
    public function keepsUserAgent(): bool
    {
        return true;
    }
}
