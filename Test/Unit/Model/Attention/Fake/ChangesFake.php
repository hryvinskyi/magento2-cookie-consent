<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Attention\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationChangesInterface as ChangesInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Api\DeclarationChangesInterface;

/**
 * The net changes of the current revision as a test sets them: a list of [kind, moment] pairs, the earliest first
 */
class ChangesFake implements DeclarationChangesInterface, ChangesInterface
{
    /**
     * @var list<TrackerChangeInterface>
     */
    private array $changes = [];

    /**
     * @param int $revision
     * @param list<array{0: TrackerChangeKind, 1: int}> $changes each change's kind and the moment it happened (unix)
     * @param \DateTimeImmutable $epoch any moment, which the changes' moments are taken from
     */
    public function __construct(private readonly int $revision, array $changes, \DateTimeImmutable $epoch)
    {
        foreach ($changes as $index => [$kind, $at]) {
            $this->changes[] = new class ($index, $kind, $epoch->setTimestamp($at)) implements TrackerChangeInterface {
                public function __construct(
                    private readonly int $id,
                    private readonly TrackerChangeKind $kind,
                    private readonly \DateTimeImmutable $at
                ) {
                }

                public function getTrackerId(): int
                {
                    return $this->id;
                }

                public function getStorageKind(): StorageKind
                {
                    return StorageKind::Cookie;
                }

                public function getPattern(): string
                {
                    return '_t' . $this->id;
                }

                public function getChange(): TrackerChangeKind
                {
                    return $this->kind;
                }

                public function getChangedAt(): \DateTimeImmutable
                {
                    return $this->at;
                }
            };
        }
    }

    public function sinceCurrentRevision(): ChangesInterface
    {
        return $this;
    }

    public function getRevision(): int
    {
        return $this->revision;
    }

    public function getChanges(): array
    {
        return $this->changes;
    }

    public function count(TrackerChangeKind $change): int
    {
        return count(array_filter(
            $this->changes,
            static fn (TrackerChangeInterface $candidate): bool => $candidate->getChange() === $change
        ));
    }

    public function changeOf(int $trackerId): ?TrackerChangeKind
    {
        return null;
    }
}
