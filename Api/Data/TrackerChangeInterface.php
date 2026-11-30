<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * The net change of one tracker since the policy revision was last raised
 *
 * A tracker that still exists carries its id and is added or edited; a removed one carries only the storage kind
 * and the pattern it had, since its id points at nothing any more. Immutable.
 *
 * @api
 */
interface TrackerChangeInterface
{
    /**
     * The tracker's id; null for a removed tracker
     *
     * @return int|null
     */
    public function getTrackerId(): ?int;

    /**
     * Where the tracker stores
     *
     * @return StorageKind
     */
    public function getStorageKind(): StorageKind;

    /**
     * The tracker's pattern after its last change; for a removed tracker, the pattern it had
     *
     * @return string
     */
    public function getPattern(): string;

    /**
     * The net change: added, edited or removed
     *
     * @return TrackerChangeKind
     */
    public function getChange(): TrackerChangeKind;

    /**
     * When the first of the changes it nets happened, in UTC
     *
     * @return \DateTimeImmutable
     */
    public function getChangedAt(): \DateTimeImmutable;
}
