<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\StatusFactInterface;

/**
 * Contributes facts to the status card
 *
 * A module contributes by adding an item to the `statusFactProviders` array argument of the type
 * `Hryvinskyi\CookieConsent\Model\Status\StatusFacts` in its global `di.xml`, with a `sortOrder` on the item: the
 * card lists the facts in that order, and of two facts with one code keeps the first. Facts are built through
 * {@see StatusFactFactoryInterface}; their label and value are worded and translated by the contributing module. A
 * provider that throws is left out and logged.
 *
 * @api
 */
interface StatusFactProviderInterface
{
    /**
     * The facts for one store view, or for every store view
     *
     * @param int|null $storeId a storefront store view; null for every one
     * @return list<StatusFactInterface> none when the provider has nothing to say
     */
    public function facts(?int $storeId): array;
}
