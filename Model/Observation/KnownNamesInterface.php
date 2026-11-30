<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * The names the inbox holds, per storage kind, with the last day each was counted, its evidence and its status
 *
 * What the reporter decides from before it touches the table: a name counted today with evidence that cannot rise
 * costs nothing. It is a shortcut, never the authority: every write it leads to is conditional on what the table
 * holds, so an entry that is out of date costs a query, never a wrong row.
 *
 * @phpstan-type KnownName array{day: string, evidence: Evidence, status: ObservationStatus}
 */
interface KnownNamesInterface
{
    /**
     * What is known of the name; null when the inbox does not hold it
     *
     * @param StorageKind $kind
     * @param string $name
     * @return KnownName|null
     */
    public function get(StorageKind $kind, string $name): ?array;

    /**
     * Note what the inbox now holds for the name
     *
     * @param StorageKind $kind
     * @param string $name
     * @param string $day YYYY-MM-DD, the last day it was counted
     * @param Evidence $evidence
     * @param ObservationStatus $status
     * @return void
     */
    public function put(
        StorageKind $kind,
        string $name,
        string $day,
        Evidence $evidence,
        ObservationStatus $status
    ): void;

    /**
     * Note that the inbox no longer holds the name
     *
     * @param StorageKind $kind
     * @param string $name
     * @return void
     */
    public function remove(StorageKind $kind, string $name): void;

    /**
     * Keep what was noted since the last call, so the next request starts from it; nothing when nothing was noted
     *
     * @return void
     */
    public function store(): void;

    /**
     * Drop everything known, in memory and kept; the next question reads the table again
     *
     * @return void
     */
    public function forget(): void;
}
