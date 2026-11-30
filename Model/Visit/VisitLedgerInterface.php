<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Visit;

use Hryvinskyi\CookieConsent\Api\Data\VisitKind;

/**
 * Where visits are counted: one number per day, store view and kind, and nothing about a visitor
 */
interface VisitLedgerInterface
{
    /**
     * Add visits to the day's count of a store view and kind, starting it when there is none
     *
     * One step that cannot lose a count to another adding at the same moment.
     *
     * @param string $day YYYY-MM-DD, a UTC date
     * @param int $storeId
     * @param VisitKind $kind
     * @param int $visits 1 or more
     * @return void
     */
    public function add(string $day, int $storeId, VisitKind $kind, int $visits): void;
}
