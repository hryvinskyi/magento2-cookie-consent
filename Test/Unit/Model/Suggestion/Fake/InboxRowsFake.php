<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamp;
use Hryvinskyi\CookieConsent\Model\Observation\StatusRowsInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;

/**
 * The observation table's status writes and the transaction they share with the tracker table, over the inbox and
 * tracker fakes
 *
 * Opening a transaction keeps a copy of both; rolling back puts the copy back, so a test sees exactly what a
 * rollback leaves. Every step is noted in order. As on the real tables, an observation whose tracker is already gone
 * no longer names it, so it cannot be reopened.
 */
class InboxRowsFake implements StatusRowsInterface
{
    /**
     * Every step, in order: open, commit, rollback, each lock with its tracker id, and each write with its
     * observation id
     *
     * @var list<string>
     */
    public array $journal = [];

    /**
     * Observation id → the stamp its declaration wrote
     *
     * @var array<int, DecisionStamp>
     */
    public array $stamps = [];

    /**
     * @var array{observations: array<int, ObservationInterface>, trackers: array<int, TrackerFake>}|null
     */
    private ?array $copy = null;

    public function __construct(
        private readonly Observations $observations,
        private readonly TrackerStoreFake $trackers
    ) {
    }

    public function openTransaction(): void
    {
        $this->journal[] = 'open';
        $this->copy = ['observations' => $this->observations->byId, 'trackers' => $this->trackers->trackers];
    }

    public function commitTransaction(): void
    {
        $this->journal[] = 'commit';
        $this->copy = null;
    }

    public function rollBackTransaction(): void
    {
        $this->journal[] = 'rollback';
        if ($this->copy !== null) {
            $this->observations->byId = $this->copy['observations'];
            $this->trackers->trackers = $this->copy['trackers'];
        }
        $this->copy = null;
    }

    public function markDeclared(int $id, int $trackerId, DecisionStamp $stamp): bool
    {
        $this->journal[] = 'declared ' . $id;
        $observation = $this->observations->byId[$id] ?? null;
        if ($observation === null || $observation->getStatus() !== ObservationStatus::Waiting) {
            return false;
        }
        $this->observations->change($id, ObservationStatus::Declared, $trackerId, $observation->isAutoBarred());
        $this->stamps[$id] = $stamp;

        return true;
    }

    public function stampDeclaredAs(int $trackerId, DecisionStamp $stamp): void
    {
        $this->journal[] = 'stamp ' . $trackerId;
        foreach ($this->observations->byId as $observation) {
            if ($observation->getStatus() === ObservationStatus::Declared
                && $observation->getTrackerId() === $trackerId
            ) {
                $this->stamps[$observation->getId()] = $stamp;
            }
        }
    }

    public function markIgnored(int $id, DecisionStamp $stamp): bool
    {
        throw new \LogicException('Ignoring is a person\'s act on the inbox, not one the suggestions make.');
    }

    public function markRestored(int $id): bool
    {
        throw new \LogicException('Restoring is a person\'s act on the inbox, not one the suggestions make.');
    }

    public function deleteWaiting(int $id): bool
    {
        $this->journal[] = 'delete ' . $id;
        $observation = $this->observations->byId[$id] ?? null;
        if ($observation === null || $observation->getStatus() !== ObservationStatus::Waiting) {
            return false;
        }
        unset($this->observations->byId[$id]);

        return true;
    }

    public function lockDeclaredAs(int $trackerId): ?int
    {
        $this->journal[] = 'lock ' . $trackerId;
        $tracker = $this->trackers->trackers[$trackerId] ?? null;
        if ($tracker === null || $tracker->isReviewed()) {
            return null;
        }
        foreach ($this->observations->byId as $observation) {
            if ($observation->getStatus() === ObservationStatus::Declared
                && $observation->getTrackerId() === $trackerId
            ) {
                return $observation->getId();
            }
        }

        return null;
    }

    public function markReopened(int $id, int $trackerId): bool
    {
        $this->journal[] = 'reopen ' . $id;
        $observation = $this->observations->byId[$id] ?? null;
        if ($observation === null
            || !isset($this->trackers->trackers[$trackerId])
            || $observation->getStatus() !== ObservationStatus::Declared
            || $observation->getTrackerId() !== $trackerId
        ) {
            return false;
        }
        $this->observations->change($id, ObservationStatus::Waiting, null, true);

        return true;
    }
}
