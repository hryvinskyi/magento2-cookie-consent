<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\RecordPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;

/**
 * Lists stored consent records by period, store view and decision method, a page at a time
 *
 * Pages run newest first and are reached by a cursor, never by an offset, so a page costs the same however deep it
 * lies; a caller that wants to go back keeps the cursors it has seen. Test-mode records are left out unless the
 * query asks for them, in the list and in the count alike.
 *
 * @api
 */
interface ConsentRecordSearchInterface
{
    /** How far a count goes before it stops and says it stopped */
    public const COUNT_CAP = 100000;

    /**
     * The page of records the query asks for, the cursor of the next page and how many match in all
     *
     * @param RecordQueryInterface $query
     * @return RecordPageInterface
     */
    public function search(RecordQueryInterface $query): RecordPageInterface;
}
