<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Listing;

use Hryvinskyi\CookieConsent\Api\Data\ObservationListPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListRowInterface;

/**
 * Creates pages of the inbox
 */
interface ObservationListPageFactoryInterface
{
    /**
     * A page
     *
     * @param list<ObservationListRowInterface> $rows
     * @param int $total
     * @param bool $more
     * @return ObservationListPageInterface
     */
    public function create(array $rows, int $total, bool $more): ObservationListPageInterface;
}
