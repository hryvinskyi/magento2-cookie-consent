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
 * Everything that needs fixing, from every contributor, most urgent first
 *
 * @api
 */
interface AttentionItemsInterface
{
    /**
     * The items of every provider, most urgent first
     *
     * Ordered by severity (errors, warnings, the rest), then by their sort order, then in the order the providers
     * are listed.
     *
     * A provider that throws is left out and logged with its class and the exception's message.
     *
     * @param int|null $storeId a storefront store view; null for every one
     * @return list<AttentionItemInterface>
     */
    public function forStore(?int $storeId = null): array;
}
