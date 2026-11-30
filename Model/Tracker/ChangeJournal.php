<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;

/**
 * Journals the changes of declared trackers under the policy revision current when they are made
 *
 * Whoever writes a tracker calls it inside the write's transaction, after the row is written and before the
 * commit, so a failed journal write fails the tracker write and a rolled-back write leaves no journal row. An
 * insert is added, a delete removed, and an update edited only when it changes something a visitor reads. The
 * journal of older revisions is not kept: the daily prune deletes it.
 */
class ChangeJournal
{
    /**
     * @param ChangeJournalRowsInterface $rows
     * @param PolicyRevisionInterface $revision
     * @param VisibleChange $visibleChange
     */
    public function __construct(
        private readonly ChangeJournalRowsInterface $rows,
        private readonly PolicyRevisionInterface $revision,
        private readonly VisibleChange $visibleChange
    ) {
    }

    /**
     * Journal a written tracker: added when it is new, edited when a visitor reads something else of it
     *
     * @param TrackerInterface|null $stored the stored row as it was before the write; null for an insert
     * @param TrackerInterface $saved the tracker as written, with its id
     * @return void
     * @throws \LogicException the written tracker has no id
     */
    public function recordSave(?TrackerInterface $stored, TrackerInterface $saved): void
    {
        if ($stored !== null && !$this->visibleChange->isEdit($stored, $saved)) {
            return;
        }
        $trackerId = $saved->getId()
            ?? throw new \LogicException('A tracker is journaled only once it is written and has an id.');

        $this->rows->append(
            $trackerId,
            $saved->getStorageKind(),
            $saved->getPattern(),
            $stored === null ? TrackerChangeKind::Added : TrackerChangeKind::Edited,
            $this->revision->current()
        );
    }

    /**
     * Journal a deleted tracker, with the storage kind and the pattern it had
     *
     * @param TrackerInterface $removed the stored tracker being deleted
     * @return void
     */
    public function recordRemoval(TrackerInterface $removed): void
    {
        $this->rows->append(
            $removed->getId(),
            $removed->getStorageKind(),
            $removed->getPattern(),
            TrackerChangeKind::Removed,
            $this->revision->current()
        );
    }

    /**
     * Delete the changes made under every revision before the current one
     *
     * @return int how many changes were deleted
     */
    public function prune(): int
    {
        return $this->rows->pruneBefore($this->revision->current());
    }
}
