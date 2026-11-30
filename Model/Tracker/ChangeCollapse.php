<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;

/**
 * Nets the changes of one tracker into the one change a reader of the declaration sees
 *
 * Only the first and the last change count. A tracker added and then removed again never reached a visitor, so it
 * nets to nothing; one removed in the end is removed; one added and then edited is still new, so it is added; any
 * other sequence is an edit.
 */
class ChangeCollapse
{
    /**
     * The net change of a tracker's changes, given in the order they were made
     *
     * @param list<TrackerChangeKind> $changes
     * @return TrackerChangeKind|null null when the changes net to nothing, or there are none
     */
    public function net(array $changes): ?TrackerChangeKind
    {
        if ($changes === []) {
            return null;
        }
        $first = $changes[0];
        $last = $changes[count($changes) - 1];

        if ($last === TrackerChangeKind::Removed) {
            return $first === TrackerChangeKind::Added ? null : TrackerChangeKind::Removed;
        }

        return $first === TrackerChangeKind::Added ? TrackerChangeKind::Added : TrackerChangeKind::Edited;
    }
}
