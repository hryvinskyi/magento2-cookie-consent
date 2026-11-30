<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How the declared trackers changed under one policy revision, one net change per tracker
 *
 * Visitors who already chose under the revision are not asked about these changes until the revision is raised.
 * Immutable.
 *
 * @api
 */
interface DeclarationChangesInterface
{
    /**
     * The revision the changes were made under: the current one when they were read
     *
     * @return int
     */
    public function getRevision(): int;

    /**
     * Each changed tracker's net change, the earliest first
     *
     * @return list<TrackerChangeInterface>
     */
    public function getChanges(): array;

    /**
     * How many trackers have this net change
     *
     * @param TrackerChangeKind $change
     * @return int
     */
    public function count(TrackerChangeKind $change): int;

    /**
     * The net change of the tracker with this id
     *
     * @param int $trackerId
     * @return TrackerChangeKind|null null when the tracker did not change; never Removed, as a removed tracker
     *     carries no id
     */
    public function changeOf(int $trackerId): ?TrackerChangeKind;
}
