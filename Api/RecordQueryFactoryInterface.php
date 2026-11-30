<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\RecordQueryInterface;

/**
 * Creates record search queries
 *
 * @api
 */
interface RecordQueryFactoryInterface
{
    /**
     * A record search query
     *
     * @param int $limit 1 to 50
     * @param bool $includeTest whether test-mode records are listed and counted too
     * @param int|null $from unix seconds, 0 or more: records recorded at this time or later
     * @param int|null $to unix seconds, 0 or more: records recorded before this time
     * @param int|null $storeId 0 to 65 535; null for every store view
     * @param DecisionMethod|null $method null for every method
     * @param int|null $before a cursor from a previous page, 1 or more; null for the newest records
     * @return RecordQueryInterface
     * @throws \InvalidArgumentException when a value is outside its range
     */
    public function create(
        int $limit,
        bool $includeTest = false,
        ?int $from = null,
        ?int $to = null,
        ?int $storeId = null,
        ?DecisionMethod $method = null,
        ?int $before = null
    ): RecordQueryInterface;
}
