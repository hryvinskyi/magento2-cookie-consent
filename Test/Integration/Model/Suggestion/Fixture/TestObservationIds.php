<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture;

use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;

/**
 * Tells the observations a test made — their names start with the test prefix — from the sandbox's own
 */
class TestObservationIds
{
    /**
     * @param DecidingTableRows $rows
     */
    public function __construct(private readonly DecidingTableRows $rows)
    {
    }

    /**
     * The ids among these that belong to a test's observations, in the order given
     *
     * @param list<int> $ids
     * @return list<int>
     */
    public function only(array $ids): array
    {
        $mine = array_flip($this->rows->idsNamed(ObservationTableRows::PREFIX));

        return array_values(array_filter($ids, static fn (int $id): bool => isset($mine[$id])));
    }
}
