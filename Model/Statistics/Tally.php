<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Statistics;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;

/**
 * Groups consent records into the increments of the two statistics: decisions per day, store and method, and
 * grants per day, store and category
 *
 * A day is the UTC date of the moment the server recorded the decision. Grants are counted for the decisions with a
 * choice only — accept all, an own choice, reject all — so a category's grants are always a part of those decisions:
 * the codes a withdrawal or a privacy signal carries are left out. A record grants each code it names once, however
 * often the joined list repeats it; the essential category is counted like any other.
 *
 * @phpstan-import-type FeedRow from RecordFeedInterface
 * @phpstan-type DecisionIncrement array{day: string, store_id: int, method: string, count: int}
 * @phpstan-type GrantIncrement array{day: string, store_id: int, category_code: string, count: int}
 */
class Tally
{
    private const DAY_FORMAT = 'Y-m-d';
    private const CODE_SEPARATOR = '-';

    /**
     * The increments the records add, each key once, in the order the keys first appear
     *
     * @param list<FeedRow> $records
     * @return array{decisions: list<DecisionIncrement>, grants: list<GrantIncrement>}
     */
    public function of(array $records): array
    {
        /** @var array<string, DecisionIncrement> $decisions */
        $decisions = [];
        /** @var array<string, GrantIncrement> $grants */
        $grants = [];
        foreach ($records as $record) {
            $day = gmdate(self::DAY_FORMAT, $record['recorded_at']);
            $storeId = $record['store_id'];

            $key = $day . '|' . $storeId . '|' . $record['method'];
            $decisions[$key] ??= ['day' => $day, 'store_id' => $storeId, 'method' => $record['method'], 'count' => 0];
            $decisions[$key]['count']++;

            if (DecisionMethod::tryFrom($record['method'])?->isChoice() !== true) {
                continue;
            }
            foreach ($this->codes($record['granted_codes']) as $code) {
                $key = $day . '|' . $storeId . '|' . $code;
                $grants[$key] ??= ['day' => $day, 'store_id' => $storeId, 'category_code' => $code, 'count' => 0];
                $grants[$key]['count']++;
            }
        }

        return ['decisions' => array_values($decisions), 'grants' => array_values($grants)];
    }

    /**
     * The distinct codes of a joined list
     *
     * @param string $joined
     * @return list<string>
     */
    private function codes(string $joined): array
    {
        return array_values(array_unique(array_filter(
            explode(self::CODE_SEPARATOR, $joined),
            static fn (string $code): bool => $code !== ''
        )));
    }
}
