<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

/**
 * Picks the waiting observations an advising run looks at next
 */
interface DueObservationsInterface
{
    /**
     * How many observations one page holds at most, whatever the caller asks for: a run never reads the whole
     * inbox at once
     */
    public const MAX_PAGE = 100;

    /**
     * One page of waiting observations for which at least one of the advisors is due, best first
     *
     * An advisor is due by DueRule. The server's sightings come first, then the most days seen, then the oldest
     * id: a flood of names only browsers reported cannot push aside the ones the server saw itself. One query.
     *
     * @param array<string,int> $maxAttempts each advisor's code to its attempt limit, 0 for none; none picks none
     * @param string $today the UTC day, YYYY-MM-DD
     * @param list<int> $excluded ids not to pick again, such as those the run already looked at
     * @param int $limit how many at most, and never more than MAX_PAGE; 0 or less picks none
     * @return list<int> observation ids
     */
    public function page(array $maxAttempts, string $today, array $excluded, int $limit): array;
}
