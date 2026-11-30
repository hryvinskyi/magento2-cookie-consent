<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * The observation table, read
 *
 * A name is compared byte by byte, case included: `_ga` and `_GA` are two names to a browser.
 *
 * @phpstan-type ObservationRow array{
 *     observation_id: int,
 *     storage_kind: string,
 *     name: string,
 *     status: string,
 *     evidence: string,
 *     days_seen: int,
 *     first_seen_on: string,
 *     last_seen_on: string,
 *     path: string,
 *     initiator: string,
 *     tracker_id: int|null,
 *     is_auto_barred: bool
 * }
 * @phpstan-type KnownRow array{name: string, last_seen_on: string, evidence: string, status: string}
 */
interface ObservationRowsInterface
{
    /**
     * The row with this id
     *
     * @param int $id
     * @return ObservationRow|null
     */
    public function byId(int $id): ?array;

    /**
     * The row of this storage kind with exactly this name
     *
     * @param StorageKind $kind
     * @param string $name
     * @return ObservationRow|null
     */
    public function byName(StorageKind $kind, string $name): ?array;

    /**
     * Every name of the storage kind the table holds, whatever its status, in one query
     *
     * Each with what decides whether a sighting changes it.
     *
     * @param StorageKind $kind
     * @return list<KnownRow>
     */
    public function known(StorageKind $kind): array;
}
