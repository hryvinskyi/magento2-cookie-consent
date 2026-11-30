<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;

/**
 * What declaring a set of catalogue entries did, per entry: declared, or skipped for a tracker rule's reason
 *
 * Every entry the call was given is in exactly one of the two lists, each in the order the entries were given.
 * An entry is identified by the object the caller handed in.
 *
 * @api
 */
interface KnownTrackersResultInterface
{
    /**
     * The entries that are trackers now
     *
     * @return list<KnownTrackerInterface>
     */
    public function getDeclared(): array;

    /**
     * The entries the tracker rules refused
     *
     * @return list<KnownTrackerInterface>
     */
    public function getSkipped(): array;

    /**
     * Why the tracker rules refused the entry
     *
     * @param KnownTrackerInterface $entry one of the entries the call was given
     * @return TrackerRuleReason|null null when the entry was declared or was not part of the call
     */
    public function getReason(KnownTrackerInterface $entry): ?TrackerRuleReason;
}
