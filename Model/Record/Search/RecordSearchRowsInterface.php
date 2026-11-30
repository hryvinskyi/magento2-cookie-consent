<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Search;

use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;

/**
 * The record table read as a search reads it: the ids a query matches, and how many it matches
 *
 * A query's period, store view and method each narrow the rows; test-mode rows are left out unless it asks for
 * them. Every combination of filters reads through an index.
 */
interface RecordSearchRowsInterface
{
    /**
     * The record ids the query matches below its cursor, newest first, at most the limit
     *
     * @param RecordQueryInterface $query
     * @param int $limit
     * @return list<int>
     */
    public function ids(RecordQueryInterface $query, int $limit): array;

    /**
     * How many records the query matches, whatever its cursor, reading no more than the limit of rows
     *
     * @param RecordQueryInterface $query
     * @param int $limit
     * @return int at most the limit
     */
    public function count(RecordQueryInterface $query, int $limit): int;
}
