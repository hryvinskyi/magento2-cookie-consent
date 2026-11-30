<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker\Change;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationChangesInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;

/**
 * The net changes made under one revision: a revision from 1, and at most one change per tracker id
 */
class ChangeSet implements DeclarationChangesInterface
{
    /**
     * @var array<int, TrackerChangeKind>
     */
    private array $byTracker = [];

    /**
     * @param int $revision
     * @param list<TrackerChangeInterface> $changes
     * @throws \InvalidArgumentException a revision below 1, or two changes of one tracker
     */
    public function __construct(
        private readonly int $revision,
        private readonly array $changes = []
    ) {
        if ($revision < 1) {
            throw new \InvalidArgumentException('A policy revision starts at 1.');
        }
        foreach ($changes as $change) {
            $trackerId = $change->getTrackerId();
            if ($trackerId === null) {
                continue;
            }
            if (isset($this->byTracker[$trackerId])) {
                throw new \InvalidArgumentException('A tracker has one net change, not two.');
            }
            $this->byTracker[$trackerId] = $change->getChange();
        }
    }

    /**
     * @inheritDoc
     */
    public function getRevision(): int
    {
        return $this->revision;
    }

    /**
     * @inheritDoc
     */
    public function getChanges(): array
    {
        return $this->changes;
    }

    /**
     * @inheritDoc
     */
    public function count(TrackerChangeKind $change): int
    {
        $count = 0;
        foreach ($this->changes as $item) {
            $count += $item->getChange() === $change ? 1 : 0;
        }

        return $count;
    }

    /**
     * @inheritDoc
     */
    public function changeOf(int $trackerId): ?TrackerChangeKind
    {
        return $this->byTracker[$trackerId] ?? null;
    }
}
