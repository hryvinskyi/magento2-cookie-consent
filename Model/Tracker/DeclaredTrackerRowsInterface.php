<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

/**
 * The tracker table's columns a tracker matcher needs, read as plain values
 */
interface DeclaredTrackerRowsInterface
{
    /**
     * Every row's pattern, storage kind, category code and required flag, in one query, by id
     *
     * @return list<array{pattern: string, storage_kind: string, category_code: string, is_required: bool}>
     */
    public function declared(): array;
}
