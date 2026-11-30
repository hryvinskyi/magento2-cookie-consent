<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ObservationListPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListQueryInterface;

/**
 * The inbox as the admin page lists it: one tab at a time, searched and paged
 *
 * The order is the tab's own: waiting observations flagged first — seen before a choice, then after a refusal, in
 * the last seven days — then the most seen in those days, then by the last day they were seen, newest first;
 * declared ones with the automatic declarations nobody reviewed first, then by when they were decided, newest first;
 * ignored ones by when they were ignored, newest first. Ties go to the newer row. A query may keep the flagged
 * observations only. A page is read in a fixed number of queries, whatever it holds, and nothing is written.
 *
 * @api
 */
interface ObservationListInterface
{
    /**
     * One page of the inbox
     *
     * @param ObservationListQueryInterface $query
     * @return ObservationListPageInterface
     */
    public function list(ObservationListQueryInterface $query): ObservationListPageInterface;
}
