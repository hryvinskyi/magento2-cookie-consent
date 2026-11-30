<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * The settings behind the signal that keeps the platform's own cookie restriction cookie in step with the consent
 *
 * Two of them are the platform's own and are read the way it reads them, for a store view; the third is this
 * module's. A value can reach the configuration without passing a settings form, so nothing read here is trusted.
 */
interface NativeSignalSettingsInterface
{
    /**
     * Whether the platform's cookie restriction mode is on for the store view
     *
     * @param int $storeId
     * @return bool
     */
    public function isRestrictionModeOn(int $storeId): bool;

    /**
     * How long the platform's restriction cookie lives, in seconds
     *
     * A stored value that is not a whole number from 1 up to the largest integer the storefront script reads
     * exactly reads as the platform's shipped lifetime.
     *
     * @param int $storeId
     * @return int
     */
    public function getRestrictionLifetime(int $storeId): int;

    /**
     * The category codes the merchant chose for the store view, in the order stored, each once
     *
     * Empty when none is chosen. A code is reported as stored: whether the store still has such a category is for
     * the reader to judge.
     *
     * @param int $storeId
     * @return list<string>
     */
    public function getCategoryCodes(int $storeId): array;
}
