<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;

/**
 * The settings that decide how a store asks for consent, read for one store
 *
 * A value can reach the configuration without passing the settings form (the command line, a deployment file,
 * another scope), so nothing read here is trusted: a model that is not one of the three reads as opt-in, a lifetime
 * that is not a whole number of days from 1 to 400 reads as 365 days.
 *
 * @api
 */
interface ConsentSettingsInterface
{
    /**
     * Whether the module manages consent on the store
     *
     * @param int $storeId
     * @return bool
     */
    public function isEnabled(int $storeId): bool;

    /**
     * How the store treats a visitor who has not decided yet
     *
     * @param int $storeId
     * @return ConsentModel
     */
    public function getModel(int $storeId): ConsentModel;

    /**
     * How long a visitor's decision applies, in seconds
     *
     * @param int $storeId
     * @return int
     */
    public function getLifetime(int $storeId): int;

    /**
     * Whether a browser's privacy signal counts as a refusal on the store
     *
     * @param int $storeId
     * @return bool
     */
    public function appliesPrivacySignal(int $storeId): bool;

    /**
     * Whether the page is reloaded after a visitor withdraws a category whose scripts already ran
     *
     * @param int $storeId
     * @return bool
     */
    public function reloadsOnWithdraw(int $storeId): bool;
}
