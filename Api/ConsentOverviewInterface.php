<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ChoiceOverviewInterface;

/**
 * How visitors chose over the last 7, 30 or 90 days
 *
 * Test mode is not counted. A decision made in test mode is stored flagged as a test and the statistics never add it
 * up, and a test request never counts a visit, so no figure here — the decisions, the split, the category shares,
 * the privacy-signal count — includes one.
 *
 * The period ends today and includes it; days are UTC days, as the statistics are. The figures are counted against
 * asked visits when visits were counted over the whole period ({@see VisitStatisticsInterface::isCountedThroughout()}),
 * and against the decisions with a choice otherwise. Withdrawals are not part of the split.
 *
 * @api
 */
interface ConsentOverviewInterface
{
    /**
     * How visitors chose over the period
     *
     * @param int $days 7, 30 or 90
     * @param int|null $storeId one storefront store view; null adds every store view up and lists each one
     * @return ChoiceOverviewInterface
     * @throws \InvalidArgumentException for another number of days, or a store view that has no storefront
     */
    public function choices(int $days, ?int $storeId = null): ChoiceOverviewInterface;
}
