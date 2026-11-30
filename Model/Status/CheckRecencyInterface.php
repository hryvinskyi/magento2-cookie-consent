<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Status;

/**
 * When the storefront check last finished for the store views asked about, and whether it passed
 *
 * The check runs per store view. Asked about every store view, the newest finished run of any of them answers: the
 * store has been checked as recently as its most recently checked store view.
 *
 * @phpstan-type NewestCheck array{finishedAt: int, passed: bool}
 */
interface CheckRecencyInterface
{
    /**
     * The newest finished run; null when none finished
     *
     * A run passed when it judged at least one check and none of its checks failed or was left unrun; a skipped
     * check does not apply to the store and counts as no failure.
     *
     * @param int|null $storeId a storefront store view; null for every one
     * @return NewestCheck|null
     */
    public function newest(?int $storeId): ?array;
}
