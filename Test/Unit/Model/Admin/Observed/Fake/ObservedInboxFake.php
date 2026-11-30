<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Observed\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListQueryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListRowInterface;
use Hryvinskyi\CookieConsent\Api\ObservationCountsInterface;
use Hryvinskyi\CookieConsent\Api\ObservationDecisionInterface;
use Hryvinskyi\CookieConsent\Api\ObservationListInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListPage;

/**
 * The inbox the Observed page reads and decides through: it answers every list with the rows it holds and the
 * flagged total for a flagged-only list, records every decision, and throws the refusal it is given
 */
class ObservedInboxFake implements ObservationListInterface, ObservationCountsInterface, ObservationDecisionInterface
{
    /** @var list<ObservationListQueryInterface> */
    public array $queries = [];

    /** @var list<array{0: string, 1: mixed, 2: string}> what was decided: the act, its subject and the actor */
    public array $decided = [];

    /** @var list<ObservationDraftInterface> */
    public array $drafts = [];

    /**
     * A refusal the next decision throws, if any
     *
     * @var \Throwable|null
     */
    public ?\Throwable $refusal = null;

    /**
     * @param list<ObservationListRowInterface> $rows
     * @param int $flagged
     * @param array{waiting: int, declared: int, ignored: int} $counts
     * @param list<DeclareOutcomeInterface> $outcomes what declarations answer, in turn
     */
    public function __construct(
        public array $rows = [],
        public int $flagged = 0,
        public array $counts = ['waiting' => 0, 'declared' => 0, 'ignored' => 0],
        public array $outcomes = []
    ) {
    }

    public function list(ObservationListQueryInterface $query): ObservationListPageInterface
    {
        $this->queries[] = $query;
        if ($query->isFlaggedOnly()) {
            return new ObservationListPage([], $this->flagged, $this->flagged > $query->getLimit());
        }

        return new ObservationListPage($this->rows, count($this->rows) + $query->getOffset(), false);
    }

    public function waiting(): int
    {
        return $this->counts['waiting'];
    }

    public function declared(): int
    {
        return $this->counts['declared'];
    }

    public function ignored(): int
    {
        return $this->counts['ignored'];
    }

    public function declare(
        int $observationId,
        ObservationDraftInterface $draft,
        string $actor
    ): DeclareOutcomeInterface {
        $this->decide('declare', $observationId, $actor);
        $this->drafts[] = $draft;

        return $this->nextOutcome();
    }

    public function declareMany(array $observationIds, string $categoryCode, string $actor): array
    {
        $this->decide('declareMany', [$observationIds, $categoryCode], $actor);

        return array_map(fn (): DeclareOutcomeInterface => $this->nextOutcome(), $observationIds);
    }

    public function ignore(array $observationIds, string $actor): int
    {
        $this->decide('ignore', $observationIds, $actor);

        return count($observationIds);
    }

    public function restore(int $observationId): void
    {
        $this->decide('restore', $observationId, '');
    }

    public function undo(int $trackerId): void
    {
        $this->decide('undo', $trackerId, '');
    }

    public function markReviewed(int $trackerId, string $actor): void
    {
        $this->decide('review', $trackerId, $actor);
    }

    /**
     * Record a decision, or throw the refusal set for it
     *
     * @param string $act
     * @param mixed $subject
     * @param string $actor
     * @return void
     */
    private function decide(string $act, mixed $subject, string $actor): void
    {
        if ($this->refusal !== null) {
            throw $this->refusal;
        }
        $this->decided[] = [$act, $subject, $actor];
    }

    private function nextOutcome(): DeclareOutcomeInterface
    {
        $outcome = array_shift($this->outcomes);
        if ($outcome === null) {
            throw new \LogicException('No outcome left to answer with.');
        }

        return $outcome;
    }
}
