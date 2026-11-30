<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ObservationListQueryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;

/**
 * Creates inbox list queries
 *
 * @api
 */
interface ObservationListQueryFactoryInterface
{
    /**
     * An inbox list query
     *
     * @param ObservationStatus $tab the status of the observations listed
     * @param string $search trimmed by the query; empty for every observation of the tab
     * @param int $offset 0 or more
     * @param int $limit 1 to ObservationListQueryInterface::MAX_LIMIT
     * @param bool $flaggedOnly whether only the observations seen without consent in the last seven days are listed
     * @return ObservationListQueryInterface
     * @throws \InvalidArgumentException when the offset or the limit is outside its range
     */
    public function create(
        ObservationStatus $tab,
        string $search = '',
        int $offset = 0,
        int $limit = ObservationListQueryInterface::DEFAULT_LIMIT,
        bool $flaggedOnly = false
    ): ObservationListQueryInterface;
}
