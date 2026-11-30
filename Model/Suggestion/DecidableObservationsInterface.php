<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

/**
 * Picks the waiting observations an advising run decides on again although no advisor is due for them
 *
 * An observation whose advisors have all answered is not looked at by advisors again, yet what it waited for can
 * pass: it is seen on another day, a cap of yesterday is today's no more. Only what could be declared without a
 * person is picked; the suggestion policy still decides every one.
 */
interface DecidableObservationsInterface
{
    /**
     * One page of waiting observations, not barred, seen on at least the minimum of days, holding a suggestion
     *
     * In the advising order: the server's sightings first, then the most days seen, then the oldest id. One query.
     *
     * @param int $minDays the minimum of distinct days
     * @param list<int> $excluded ids not to pick again, such as those the run already decided on
     * @param int $limit how many at most, and never more than DueObservationsInterface::MAX_PAGE
     * @return list<int> observation ids
     */
    public function page(int $minDays, array $excluded, int $limit): array;
}
