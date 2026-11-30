<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\TrackerTextInterface;

/**
 * A tracker's text for one store view, kept as it was given
 *
 * The tracker trims the fields before it creates one; the tracker rules judge the content when it is saved.
 */
class TrackerText implements TrackerTextInterface
{
    /**
     * @param int $storeId
     * @param string $purpose
     * @param string $retention
     */
    public function __construct(
        private readonly int $storeId,
        private readonly string $purpose,
        private readonly string $retention
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getPurpose(): string
    {
        return $this->purpose;
    }

    /**
     * @inheritDoc
     */
    public function getRetention(): string
    {
        return $this->retention;
    }
}
