<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake;

use Hryvinskyi\CookieConsent\Model\Config\ObservationSettingsInterface;

/**
 * The inbox's settings as the test sets them; collecting names is on for every store but those listed as off
 */
class ObservationSettingsFake implements ObservationSettingsInterface
{
    /**
     * The stores asked whether they collect names, in the order they were asked
     *
     * @var list<int>
     */
    public array $askedStores = [];

    /**
     * @param bool $enabled
     * @param int $cap
     * @param int $keepDays
     * @param list<int> $offForStores stores that collect no names while the rest follow $enabled
     */
    public function __construct(
        public bool $enabled = true,
        public int $cap = 1000,
        public int $keepDays = 30,
        public array $offForStores = []
    ) {
    }

    public function isEnabled(int $storeId): bool
    {
        $this->askedStores[] = $storeId;

        return $this->enabled && !in_array($storeId, $this->offForStores, true);
    }

    public function getCap(): int
    {
        return $this->cap;
    }

    public function getKeepDays(): int
    {
        return $this->keepDays;
    }
}
