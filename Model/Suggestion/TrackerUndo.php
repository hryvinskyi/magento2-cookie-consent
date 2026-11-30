<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewException;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\KnownNamesInterface;
use Hryvinskyi\CookieConsent\Model\Observation\StatusRowsInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Undoes a tracker that is not reviewed: the observation is reopened and barred, then the tracker is deleted
 *
 * Whether the tracker is reviewed is read twice: once to refuse with the right reason before anything is written,
 * and again, locked, inside the transaction, so a review that lands in between is not undone. The suggestion row
 * keeps the day it was declared on, which the day's cap counts. After a commit the reporter's known names are
 * forgotten.
 */
class TrackerUndo implements TrackerUndoInterface
{
    /**
     * @param TrackerRepositoryInterface $trackers
     * @param StatusRowsInterface $observationRows
     * @param KnownNamesInterface $knownNames
     */
    public function __construct(
        private readonly TrackerRepositoryInterface $trackers,
        private readonly StatusRowsInterface $observationRows,
        private readonly KnownNamesInterface $knownNames
    ) {
    }

    /**
     * @inheritDoc
     */
    public function undo(int $trackerId): void
    {
        if ($this->trackers->getById($trackerId)->isReviewed()) {
            throw new SuggestionReviewException(SuggestionReviewReason::Reviewed);
        }

        $this->observationRows->openTransaction();
        try {
            $observationId = $this->observationRows->lockDeclaredAs($trackerId);
            if ($observationId === null || !$this->observationRows->markReopened($observationId, $trackerId)) {
                throw new SuggestionReviewException($this->refusal($trackerId));
            }
            $this->trackers->deleteById($trackerId);
            $this->observationRows->commitTransaction();
        } catch (SuggestionReviewException | TrackerRuleException | LocalizedException $e) {
            $this->observationRows->rollBackTransaction();
            throw $e;
        } catch (\Exception $e) {
            $this->observationRows->rollBackTransaction();
            throw new CouldNotDeleteException(__('The tracker could not be undone.'), $e);
        }
        $this->knownNames->forget();
    }

    /**
     * Why a tracker no declared observation could be found for is not undone, read again now
     *
     * @param int $trackerId
     * @return SuggestionReviewReason
     * @throws NoSuchEntityException
     */
    private function refusal(int $trackerId): SuggestionReviewReason
    {
        return $this->trackers->getById($trackerId)->isReviewed()
            ? SuggestionReviewReason::Reviewed
            : SuggestionReviewReason::NoObservation;
    }
}
