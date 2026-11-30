<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration;

/**
 * Every stored tracker with the two texts a store's declaration may read, in one query whatever their number
 */
interface DeclarationRowsInterface
{
    /**
     * One row per tracker, in the order the trackers were stored
     *
     * The store's own text and the default text (store 0) are joined in; a text that is not stored, and a field
     * stored empty or null, read as empty strings. Nothing is filtered: which rows a declaration shows is the
     * builder's decision.
     *
     * @param int $storeId
     * @return list<array{pattern: string, storage_kind: string, category_code: string, provider: string,
     *     provider_url: string, purpose_phrase: string, retention_phrase: string, store_purpose: string,
     *     store_retention: string, default_purpose: string, default_retention: string}>
     */
    public function forStore(int $storeId): array;
}
