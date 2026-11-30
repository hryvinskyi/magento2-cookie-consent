<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * One page of the inbox, in the tab's order
 *
 * @api
 */
interface ObservationListPageInterface
{
    /**
     * The rows of the page
     *
     * @return list<ObservationListRowInterface>
     */
    public function getRows(): array;

    /**
     * How many observations the tab holds that match the search, on every page
     *
     * @return int
     */
    public function getTotal(): int;

    /**
     * Whether rows follow this page
     *
     * @return bool
     */
    public function hasMore(): bool;
}
