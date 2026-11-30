<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

/**
 * Every stored tracker with its default text and one store view's text, read in one query
 */
interface TrackerEditorRowsInterface
{
    /**
     * One row per tracker, by the category's sort order and code, then by pattern
     *
     * A text that is not stored reads as absent (its `has_` flag false and its fields empty); a stored field that is
     * null reads as empty. For store 0 there is no store view's text.
     *
     * @param int $storeId
     * @return list<array{tracker_id: int, pattern: string, storage_kind: string, category_code: string,
     *     provider: string, provider_url: string, is_required: bool, origin: string, confidence: float|null,
     *     is_reviewed: bool, source: string, created_at: int, purpose_phrase: string, retention_phrase: string,
     *     has_default_text: bool, default_purpose: string, default_retention: string, has_store_text: bool,
     *     store_purpose: string, store_retention: string}> the creation time in seconds since the epoch
     */
    public function forStore(int $storeId): array;
}
