<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How many texts one store view shows in another language, by part
 *
 * Immutable.
 *
 * @api
 */
interface StoreCoverageInterface
{
    /**
     * The store view
     *
     * @return int
     */
    public function getStoreId(): int;

    /**
     * The store view's locale, such as `de_DE`
     *
     * @return string
     */
    public function getLocale(): string;

    /**
     * Each part's code to how many of its texts fall back; only parts with at least one, in the parts' order
     *
     * @return array<string, int>
     */
    public function getMissingByPart(): array;

    /**
     * How many texts fall back, every part together
     *
     * @return int
     */
    public function getMissing(): int;
}
