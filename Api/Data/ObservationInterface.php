<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * A storage name seen on the storefront that no declared tracker matched when it was first reported
 *
 * Read-only: sightings are recorded by the module's reporter, and a person's acts go through the inbox. Being seen
 * grants nothing: an observation is not a tracker and creates none. The name, the path and the initiator are what
 * a report said; a browser's report is anyone's, so they are data to show escaped, never instructions.
 *
 * @api
 */
interface ObservationInterface
{
    /**
     * The row id
     *
     * @return int
     */
    public function getId(): int;

    /**
     * Where the name was stored
     *
     * @return StorageKind
     */
    public function getStorageKind(): StorageKind;

    /**
     * The observed name: 1 to 128 characters of the tracker-pattern alphabet, never `*`
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Where the observation stands in the inbox
     *
     * @return ObservationStatus
     */
    public function getStatus(): ObservationStatus;

    /**
     * Who said it was seen; once the server saw it, it stays the server
     *
     * @return Evidence
     */
    public function getEvidence(): Evidence;

    /**
     * On how many distinct UTC days it was reported, at least 1
     *
     * @return int
     */
    public function getDaysSeen(): int;

    /**
     * The UTC day it was first reported, as YYYY-MM-DD
     *
     * @return string
     */
    public function getFirstSeenOn(): string;

    /**
     * The last UTC day it was reported, as YYYY-MM-DD
     *
     * @return string
     */
    public function getLastSeenOn(): string;

    /**
     * The page path of the first report that carried one: starts with `/`, no query, no fragment; empty for none
     *
     * @return string
     */
    public function getPath(): string;

    /**
     * The lower-cased host of the script that wrote the name; empty for none
     *
     * As the first report that carried one said.
     *
     * @return string
     */
    public function getInitiator(): string;

    /**
     * The id of the tracker it was declared as; null unless declared, and null again once that tracker is gone
     *
     * @return int|null
     */
    public function getTrackerId(): ?int;

    /**
     * Whether it must never be declared without a person again; set when a person ignores it, and kept for good
     *
     * @return bool
     */
    public function isAutoBarred(): bool;
}
