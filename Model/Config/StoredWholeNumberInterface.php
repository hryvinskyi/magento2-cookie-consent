<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * Reads a whole-number setting — a limit a minute, a number of days — that may reach the configuration without
 * passing a settings form
 *
 * The caller decides what an unreadable value reads as: this answers null for it.
 */
interface StoredWholeNumberInterface
{
    /**
     * The whole number from 0 to the maximum stored at the path; null for anything else
     *
     * An integer is taken as it is; a string must be decimal digits, surrounding whitespace aside, and at most six of
     * them, so a longer string is out of range without being read. A float, a sign, a fraction or a word is null.
     *
     * @param string $path the configuration path
     * @param int $max the largest value the setting may hold
     * @param int|null $storeId the store view to read for; null reads the default scope
     * @return int|null
     */
    public function read(string $path, int $max, ?int $storeId = null): ?int;
}
