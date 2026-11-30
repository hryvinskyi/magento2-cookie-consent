<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewException;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewReason;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionReviewInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\Area\RequestAreas;
use Hryvinskyi\CookieConsent\Model\Suggestion\Area\RunAreaInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * A person's acts on suggestions: the area is checked first, then each act delegates
 *
 * Accepting goes through the same declaring transaction as the advising run, with the tracker reviewed and no day
 * stamped: a person's acceptance is not counted by the caps. A person may accept what the automatic path may not —
 * the essential category, a wildcard, an unknown provider, a barred observation.
 */
class SuggestionReview implements SuggestionReviewInterface
{
    /**
     * @param RunAreaInterface $area
     * @param RequestAreas $requestAreas
     * @param ObservationRepositoryInterface $observations
     * @param SuggestionRepositoryInterface $suggestions
     * @param SuggestionDeclarerInterface $declarer
     * @param TrackerUndoInterface $trackerUndo
     * @param VerdictExplainer $explainer
     */
    public function __construct(
        private readonly RunAreaInterface $area,
        private readonly RequestAreas $requestAreas,
        private readonly ObservationRepositoryInterface $observations,
        private readonly SuggestionRepositoryInterface $suggestions,
        private readonly SuggestionDeclarerInterface $declarer,
        private readonly TrackerUndoInterface $trackerUndo,
        private readonly VerdictExplainer $explainer
    ) {
    }

    /**
     * @inheritDoc
     */
    public function accept(int $observationId, string $advisor): TrackerInterface
    {
        $this->assertArea();
        $observation = $this->observations->getById($observationId);
        if ($observation->getStatus() !== ObservationStatus::Waiting) {
            throw new SuggestionReviewException(SuggestionReviewReason::NotWaiting);
        }
        try {
            $suggestion = $this->suggestions->get($observationId, $advisor);
        } catch (NoSuchEntityException $e) {
            throw new SuggestionReviewException(SuggestionReviewReason::NoSuggestion, $e);
        }

        return $this->declarer->accept($observation, $suggestion);
    }

    /**
     * @inheritDoc
     */
    public function undo(int $trackerId): void
    {
        $this->assertArea();
        $this->trackerUndo->undo($trackerId);
    }

    /**
     * @inheritDoc
     */
    public function explain(int $observationId): string
    {
        $this->assertArea();
        $observation = $this->observations->getById($observationId);

        return $this->isWaiting($observation)
            ? $this->explainer->explain($observation)
            : self::VERDICT_NOT_WAITING;
    }

    /**
     * Whether the observation still waits for a decision
     *
     * @param ObservationInterface $observation
     * @return bool
     */
    private function isWaiting(ObservationInterface $observation): bool
    {
        return $observation->getStatus() === ObservationStatus::Waiting;
    }

    /**
     * Refuse a call from a storefront or web API request
     *
     * @return void
     * @throws \LogicException
     */
    private function assertArea(): void
    {
        $area = $this->area->code();
        if ($this->requestAreas->isRequest($area)) {
            throw new \LogicException(
                'A suggestion is never accepted, undone or explained in a storefront or web API request; this one'
                    . ' is "' . $area . '". Call it from admin code, cron or the command line.'
            );
        }
    }
}
