<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationChangesInterface as ChangesInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Api\DeclarationChangesInterface;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\Change\TrackerChangeFactoryInterface;

/**
 * Reads the journal of the current revision and nets each tracker's changes, in two queries
 *
 * A tracker's changes are grouped by its id; the net change takes the storage kind and the pattern of the last
 * change and the time of the first. The trackers come in the order their first change was made.
 */
class DeclarationChanges implements DeclarationChangesInterface
{
    /**
     * @param ChangeJournalRowsInterface $rows
     * @param PolicyRevisionInterface $revision
     * @param ChangeCollapse $collapse
     * @param TrackerChangeFactoryInterface $factory
     * @param \DateTimeImmutableFactory $dates
     */
    public function __construct(
        private readonly ChangeJournalRowsInterface $rows,
        private readonly PolicyRevisionInterface $revision,
        private readonly ChangeCollapse $collapse,
        private readonly TrackerChangeFactoryInterface $factory,
        private readonly \DateTimeImmutableFactory $dates
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws \UnexpectedValueException a journal row holds no storage kind or no change
     */
    public function sinceCurrentRevision(): ChangesInterface
    {
        $revision = $this->revision->current();
        $byTracker = [];
        foreach ($this->rows->madeUnder($revision) as $row) {
            $key = $row['tracker_id'] === null
                ? 'removed:' . $row['storage_kind'] . ':' . $row['pattern']
                : 'tracker:' . $row['tracker_id'];
            $byTracker[$key][] = $row;
        }

        $changes = [];
        foreach ($byTracker as $rows) {
            $net = $this->collapse->net(array_map(
                static fn (array $row): TrackerChangeKind => TrackerChangeKind::tryFrom($row['change'])
                    ?? throw new \UnexpectedValueException('A tracker change journal row holds no known change.'),
                $rows
            ));
            if ($net === null) {
                continue;
            }
            $last = $rows[count($rows) - 1];
            $changes[] = $this->factory->change(
                $net === TrackerChangeKind::Removed ? null : $last['tracker_id'],
                StorageKind::tryFrom($last['storage_kind'])
                    ?? throw new \UnexpectedValueException('A tracker change journal row holds no storage kind.'),
                $last['pattern'],
                $net,
                $this->dates->create(['datetime' => '@' . $rows[0]['changed_at']])
            );
        }

        return $this->factory->set($revision, $changes);
    }
}
