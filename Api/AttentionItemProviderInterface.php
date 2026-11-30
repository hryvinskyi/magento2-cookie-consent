<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterface;

/**
 * Contributes things that need fixing to the attention list
 *
 * A module contributes by adding an item to the `attentionItemProviders` array argument of the type
 * `Hryvinskyi\CookieConsent\Model\Attention\AttentionItems`, the implementation of {@see AttentionItemsInterface},
 * in its global `di.xml`. Items are built through {@see AttentionItemFactoryInterface}; their words are the
 * contributing module's own, translated. A provider that throws is left out and logged, so one broken contributor
 * never empties the list.
 *
 * @api
 */
interface AttentionItemProviderInterface
{
    /**
     * The things that need fixing for one store view, or for every store view
     *
     * @param int|null $storeId a storefront store view; null for every one
     * @return list<AttentionItemInterface> none when nothing needs fixing
     */
    public function items(?int $storeId): array;
}
