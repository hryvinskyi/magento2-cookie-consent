<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The observations in the inbox, read
 *
 * Nothing here writes: sightings are recorded by the module's reporter, and a person's acts go through the inbox.
 * Every read goes to the table. A row that cannot be read as an observation (a value only a hand edit could
 * store) is treated as absent.
 *
 * @api
 */
interface ObservationRepositoryInterface
{
    /**
     * The observation with this id
     *
     * @param int $id
     * @return ObservationInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $id): ObservationInterface;

    /**
     * The observation of this storage kind with exactly this name, compared byte by byte, case included
     *
     * @param StorageKind $kind
     * @param string $name
     * @return ObservationInterface|null null when the inbox holds no such name
     */
    public function find(StorageKind $kind, string $name): ?ObservationInterface;
}
