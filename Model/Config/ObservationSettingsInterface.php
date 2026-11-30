<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

/**
 * The settings of the observation inbox, one inbox for the installation
 *
 * Whether names are collected is set per website and read for the store a sighting comes from; the inbox's size and
 * how long it keeps a name are one value for the installation, read from the default scope.
 *
 * A value can reach the configuration without passing the settings form (the command line, a deployment file),
 * so nothing read here is trusted: a cap that is not a whole number from 100 to 10 000 reads as 1 000, a keep
 * that is not a whole number of days from 1 to 365 reads as 30.
 */
interface ObservationSettingsInterface
{
    /**
     * Whether sightings on the store are recorded at all
     *
     * @param int $storeId the store the sighting comes from
     * @return bool
     */
    public function isEnabled(int $storeId): bool;

    /**
     * How many waiting observations the inbox holds at most
     *
     * @return int
     */
    public function getCap(): int;

    /**
     * After how many days without a sighting a waiting observation is deleted
     *
     * @return int
     */
    public function getKeepDays(): int;
}
