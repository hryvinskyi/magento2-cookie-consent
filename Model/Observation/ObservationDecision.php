<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclareResult;
use Hryvinskyi\CookieConsent\Api\Data\ObservationDraftInterface;
use Hryvinskyi\CookieConsent\Api\ObservationDecisionInterface;
use Hryvinskyi\CookieConsent\Api\ObservationDraftFactoryInterface;
use Hryvinskyi\CookieConsent\Api\ObservationInboxInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionReviewInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\DeclareOutcomeFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\DraftDeclarationInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\ReviewMarking;
use Magento\Framework\Exception\CouldNotSaveException;
use Psr\Log\LoggerInterface;

/**
 * A person's decisions on the admin page, each stamped with the actor and the server's time now
 *
 * The stamp is made before anything is read, so an actor that cannot be stamped refuses the act whole. Declaring
 * goes through the draft declaration, one transaction an observation; undoing goes through the suggestion review,
 * restoring through the inbox. A declaration among several that cannot be stored is logged by ids and the class of
 * the failure — never the name, which is anyone's to invent — and reported as failed while the others go on.
 */
class ObservationDecision implements ObservationDecisionInterface
{
    /**
     * @param DraftDeclarationInterface $declaration
     * @param ObservationDraftFactoryInterface $drafts
     * @param DeclareOutcomeFactoryInterface $outcomes
     * @param StatusRowsInterface $rows
     * @param ObservationInboxInterface $inbox
     * @param SuggestionReviewInterface $review
     * @param ReviewMarking $reviewMarking
     * @param KnownNamesInterface $knownNames
     * @param DecisionStamps $stamps
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly DraftDeclarationInterface $declaration,
        private readonly ObservationDraftFactoryInterface $drafts,
        private readonly DeclareOutcomeFactoryInterface $outcomes,
        private readonly StatusRowsInterface $rows,
        private readonly ObservationInboxInterface $inbox,
        private readonly SuggestionReviewInterface $review,
        private readonly ReviewMarking $reviewMarking,
        private readonly KnownNamesInterface $knownNames,
        private readonly DecisionStamps $stamps,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function declare(
        int $observationId,
        ObservationDraftInterface $draft,
        string $actor
    ): DeclareOutcomeInterface {
        return $this->declaration->declare($observationId, $draft, $this->stamps->byPerson($actor));
    }

    /**
     * @inheritDoc
     */
    public function declareMany(array $observationIds, string $categoryCode, string $actor): array
    {
        $stamp = $this->stamps->byPerson($actor);
        $draft = $this->drafts->create($categoryCode);

        $outcomes = [];
        foreach ($observationIds as $observationId) {
            try {
                $outcomes[] = $this->declaration->declare($observationId, $draft, $stamp);
            } catch (CouldNotSaveException $e) {
                $this->logger->error(
                    'Cookie consent: one observation of several could not be declared; the others went on.',
                    ['observation_id' => $observationId, 'failure' => get_class($e->getPrevious() ?? $e)]
                );
                $outcomes[] = $this->outcomes->refused(DeclareResult::Failed, $observationId, '');
            }
        }

        return $outcomes;
    }

    /**
     * @inheritDoc
     */
    public function ignore(array $observationIds, string $actor): int
    {
        $stamp = $this->stamps->byPerson($actor);

        $ignored = 0;
        try {
            foreach ($observationIds as $observationId) {
                $ignored += $this->rows->markIgnored($observationId, $stamp) ? 1 : 0;
            }
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('The observations could not be ignored.'), $e);
        } finally {
            if ($ignored > 0) {
                $this->knownNames->forget();
            }
        }

        return $ignored;
    }

    /**
     * @inheritDoc
     */
    public function restore(int $observationId): void
    {
        $this->inbox->restore($observationId);
    }

    /**
     * @inheritDoc
     */
    public function undo(int $trackerId): void
    {
        $this->review->undo($trackerId);
    }

    /**
     * @inheritDoc
     */
    public function markReviewed(int $trackerId, string $actor): void
    {
        $this->reviewMarking->markReviewed($trackerId, $this->stamps->byPerson($actor));
    }
}
