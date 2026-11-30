<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;

/**
 * Who a new name may push out of a full inbox
 *
 * Only waiting rows count towards the cap and only waiting rows are ever pushed out; declared and ignored rows are
 * never touched. For each evidence of the new name, the table lists the waiting rows it may evict, in the order
 * they are tried; the first that has a row takes the new name's place, and when none has one the new name is
 * dropped:
 *
 * | new name | may evict, in order                                                                              |
 * |----------|--------------------------------------------------------------------------------------------------|
 * | browser  | a browser row seen on no more days than the new name: the one last seen longest ago, then the     |
 * |          | lowest id                                                                                         |
 * | server   | 1. any browser row: the one seen on the fewest days, then last seen longest ago, then the lowest id |
 * |          | 2. a server row seen on no more days than the new name: the one last seen longest ago, then the   |
 * |          |    lowest id                                                                                      |
 *
 * What this buys: under a flood of invented names, the names seen on one day churn among themselves and the oldest
 * go first, so a flood mostly pushes out its own earlier rows. A name a visitor's browser reported on two days, and
 * every name the server saw itself, stays whatever a browser reports; and the moment the flood stops, real new
 * names get in again at once, without waiting for the flood to be pruned.
 */
class CapRules
{
    /**
     * New evidence → the rows it may evict, in order: [their evidence, capped at the new name's days]
     *
     * @var array<string, list<array{Evidence, bool}>>
     */
    private const EVICTABLE = [
        'browser' => [[Evidence::Browser, true]],
        'server' => [[Evidence::Browser, false], [Evidence::Server, true]],
    ];

    /**
     * The waiting rows a new name may evict, in the order they are tried
     *
     * Each names the evidence of the rows and the most days such a row may have been seen on; null for any number
     * of days. A row capped by days is chosen by when it was last seen, an uncapped one by its days first.
     *
     * @param Evidence $evidence the new name's
     * @param int $daysSeen on how many days the new name was seen
     * @return list<array{evidence: Evidence, maxDays: int|null}>
     */
    public function candidates(Evidence $evidence, int $daysSeen): array
    {
        return array_map(
            static fn (array $candidate): array => [
                'evidence' => $candidate[0],
                'maxDays' => $candidate[1] ? $daysSeen : null,
            ],
            self::EVICTABLE[$evidence->value]
        );
    }
}
