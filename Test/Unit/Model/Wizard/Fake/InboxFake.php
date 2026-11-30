<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclareResult;
use Hryvinskyi\CookieConsent\Api\Data\HoldBackResult;
use Hryvinskyi\CookieConsent\Api\Data\ObservationDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListQueryInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\ObservationDecisionInterface;
use Hryvinskyi\CookieConsent\Api\ObservationListInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\DeclareOutcome;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListPage;
use Hryvinskyi\CookieConsent\Model\Observation\Listing\ObservationListRow;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake\TrackerFake;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The inbox: its waiting observations, newest first, their catalogue suggestions, and declaring them into the
 * tracker store the way the inbox does — the tracker rules refuse an unknown category, a name no longer waiting is
 * gone
 */
class InboxFake implements ObservationListInterface, ObservationDecisionInterface, SuggestionRepositoryInterface
{
    /**
     * @var list<array{0: int, 1: ObservationDraftInterface, 2: string}>
     */
    public array $declared = [];

    /**
     * @var list<ObservationListQueryInterface>
     */
    public array $queries = [];

    /**
     * @param TrackerStoreFake $store
     * @param list<ObservationInterface> $waiting newest first
     * @param array<int, SuggestionInterface> $suggestions the catalogue's, by observation id
     * @param int $total how many wait in all
     */
    public function __construct(
        private readonly TrackerStoreFake $store,
        private array $waiting,
        private readonly array $suggestions,
        private int $total
    ) {
    }

    public function list(ObservationListQueryInterface $query): ObservationListPageInterface
    {
        $this->queries[] = $query;
        $rows = [];
        foreach (array_slice($this->waiting, $query->getOffset(), $query->getLimit()) as $observation) {
            $rows[] = new ObservationListRow(
                observation: $observation,
                catalogueSuggestion: $this->suggestions[$observation->getId()] ?? null
            );
        }

        return new ObservationListPage($rows, $this->total, false);
    }

    public function declare(
        int $observationId,
        ObservationDraftInterface $draft,
        string $actor
    ): DeclareOutcomeInterface {
        if ($actor === '') {
            throw new \InvalidArgumentException('No person is named.');
        }
        $this->declared[] = [$observationId, $draft, $actor];
        $observation = null;
        $others = [];
        foreach ($this->waiting as $candidate) {
            if ($candidate->getId() === $observationId) {
                $observation = $candidate;
                continue;
            }
            $others[] = $candidate;
        }
        if ($observation === null) {
            return $this->outcome(DeclareResult::Gone, $observationId, '', '');
        }
        if (!$this->store->hasCategory($draft->getCategoryCode())) {

            return $this->outcome(
                DeclareResult::TrackerRefused,
                $observationId,
                $observation->getName(),
                'category_unknown'
            );
        }
        $this->waiting = $others;
        --$this->total;
        $tracker = new TrackerFake(
            $draft->getPattern() !== '' ? $draft->getPattern() : $observation->getName(),
            $observation->getStorageKind(),
            $draft->getCategoryCode(),
            $draft->getProvider(),
            $draft->getProviderUrl(),
            false,
            TrackerInterface::ORIGIN_MANUAL,
            null,
            true,
            '',
            '',
            null,
            TrackerInterface::SOURCE_OBSERVED
        );
        $tracker->setText(0, $draft->getPurpose(), $draft->getRetention());
        $this->store->hold($tracker);

        return $this->outcome(DeclareResult::Declared, $observationId, $observation->getName(), '', $tracker->id);
    }

    public function declareMany(array $observationIds, string $categoryCode, string $actor): array
    {
        throw new \LogicException('The wizard declares one name at a time.');
    }

    public function ignore(array $observationIds, string $actor): int
    {
        throw new \LogicException('The wizard ignores nothing.');
    }

    public function restore(int $observationId): void
    {
        throw new \LogicException('The wizard restores nothing.');
    }

    public function undo(int $trackerId): void
    {
        throw new \LogicException('The wizard undoes nothing.');
    }

    public function markReviewed(int $trackerId, string $actor): void
    {
        throw new \LogicException('The wizard reviews nothing.');
    }

    public function forObservation(int $observationId): array
    {
        $suggestion = $this->suggestions[$observationId] ?? null;

        return $suggestion === null ? [] : [$suggestion];
    }

    public function get(int $observationId, string $advisor): SuggestionInterface
    {
        $suggestion = $this->suggestions[$observationId] ?? null;
        if ($suggestion === null || $suggestion->getAdvisor() !== $advisor) {
            throw new NoSuchEntityException(__('No suggestion.'));
        }

        return $suggestion;
    }

    private function outcome(
        DeclareResult $result,
        int $observationId,
        string $name,
        string $detail,
        ?int $trackerId = null
    ): DeclareOutcomeInterface {
        return new DeclareOutcome(
            $result,
            $observationId,
            $name,
            $detail,
            '',
            '',
            HoldBackResult::None,
            '',
            '',
            '',
            false,
            $trackerId
        );
    }
}
