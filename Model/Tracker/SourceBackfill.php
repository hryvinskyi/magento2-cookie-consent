<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;

/**
 * Gives the trackers stored before the source was recorded the source their origin and observations tell
 *
 * The first rule that holds decides: a tracker from a catalogue is known; one an advisor proposed, or one an
 * observation was declared as, is observed; any other is hand. It is the source the tracker factory would have
 * given each, so running it again changes nothing.
 */
class SourceBackfill
{
    /**
     * @param SourceBackfillRowsInterface $rows
     */
    public function __construct(private readonly SourceBackfillRowsInterface $rows)
    {
    }

    /**
     * Fill the source of every tracker still of the default source
     *
     * @return int how many trackers changed source
     */
    public function fill(): int
    {
        $bySource = [];
        foreach ($this->rows->toFill() as $row) {
            $bySource[$this->sourceOf($row['origin'], $row['observed'])][] = $row['tracker_id'];
        }
        unset($bySource[TrackerInterface::SOURCE_HAND]);

        $filled = 0;
        foreach ($bySource as $source => $trackerIds) {
            $this->rows->fill($source, $trackerIds);
            $filled += count($trackerIds);
        }

        return $filled;
    }

    /**
     * The source of a tracker of this origin
     *
     * @param string $origin
     * @param bool $observed whether an observation was declared as the tracker
     * @return string
     */
    public function sourceOf(string $origin, bool $observed): string
    {
        if ($origin === TrackerInterface::ORIGIN_CATALOG) {
            return TrackerInterface::SOURCE_KNOWN;
        }

        return $origin !== TrackerInterface::ORIGIN_MANUAL || $observed
            ? TrackerInterface::SOURCE_OBSERVED
            : TrackerInterface::SOURCE_HAND;
    }
}
