<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Observed;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;
use Hryvinskyi\CookieConsent\Api\Exception\ObservationRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\ObservationDecisionInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Runs what a person decides on the Observed page, as the actor the endpoint names, and answers each with the counts
 * of the inbox after it
 *
 * - declare: `{"outcome", "counts"}`; a refusal of the inbox is the outcome's result, not a failure;
 * - declare many: `{"outcomes": [outcome, in the order of the ids], "counts"}`, each declared on its own;
 * - ignore: `{"ignored": how many still waited and were ignored, "counts"}`;
 * - restore, undo, review: `{"counts"}`.
 *
 * Restoring what is not ignored is refused as `not_ignored`, an observation that no longer exists as
 * `unknown_observation`; undoing a tracker that was reviewed or has no declared observation as `not_undoable`, a
 * tracker that no longer exists as `unknown_tracker`, one the tracker rules keep as `tracker_refused`. Each of those
 * answers 400 with its reason, and changed nothing.
 *
 * @phpstan-import-type Outcome from DeclareOutcomePresenter
 * @phpstan-import-type Counts from ObservedListing
 */
class ObservedWrites
{
    public const REASON_UNKNOWN_OBSERVATION = 'unknown_observation';
    public const REASON_NOT_IGNORED = 'not_ignored';
    public const REASON_UNKNOWN_TRACKER = 'unknown_tracker';
    public const REASON_NOT_UNDOABLE = 'not_undoable';
    public const REASON_TRACKER_REFUSED = 'tracker_refused';

    /**
     * @param ObservationDecisionInterface $decision
     * @param ObservedRequest $request
     * @param DeclareOutcomePresenter $outcomes
     * @param ObservedListing $listing
     */
    public function __construct(
        private readonly ObservationDecisionInterface $decision,
        private readonly ObservedRequest $request,
        private readonly DeclareOutcomePresenter $outcomes,
        private readonly ObservedListing $listing
    ) {
    }

    /**
     * Declare one waiting observation with what the drawer filled in
     *
     * @param array<mixed> $body
     * @param string $actor the admin user's name
     * @return array{outcome: Outcome, counts: Counts}
     * @throws InvalidWizardRequestException
     * @throws \Magento\Framework\Exception\CouldNotSaveException
     */
    public function declare(array $body, string $actor): array
    {
        $outcome = $this->decision->declare(
            $this->request->observationId($body),
            $this->request->draft($body),
            $actor
        );

        return ['outcome' => $this->outcomes->outcome($outcome), 'counts' => $this->listing->counts()];
    }

    /**
     * Declare the selected observations in one category, each by its observed name and without a rule
     *
     * @param array<mixed> $body
     * @param string $actor the admin user's name
     * @return array{outcomes: list<Outcome>, counts: Counts}
     * @throws InvalidWizardRequestException
     */
    public function declareMany(array $body, string $actor): array
    {
        $outcomes = $this->decision->declareMany(
            $this->request->observationIds($body),
            $this->request->category($body),
            $actor
        );

        return [
            'outcomes' => array_map(
                fn (DeclareOutcomeInterface $outcome): array => $this->outcomes->outcome($outcome),
                $outcomes
            ),
            'counts' => $this->listing->counts(),
        ];
    }

    /**
     * Ignore the selected observations that still wait
     *
     * @param array<mixed> $body
     * @param string $actor the admin user's name
     * @return array{ignored: int, counts: Counts}
     * @throws InvalidWizardRequestException
     * @throws \Magento\Framework\Exception\CouldNotSaveException
     */
    public function ignore(array $body, string $actor): array
    {
        $ignored = $this->decision->ignore($this->request->observationIds($body), $actor);

        return ['ignored' => $ignored, 'counts' => $this->listing->counts()];
    }

    /**
     * Put an ignored observation back under the waiting ones
     *
     * @param array<mixed> $body
     * @return array{counts: Counts}
     * @throws InvalidWizardRequestException
     * @throws \Magento\Framework\Exception\CouldNotSaveException
     */
    public function restore(array $body): array
    {
        $id = $this->request->observationId($body);
        try {
            $this->decision->restore($id);
        } catch (NoSuchEntityException $missing) {
            $this->refuse(self::REASON_UNKNOWN_OBSERVATION, 'The observation to restore does not exist.', $missing);
        } catch (ObservationRuleException $refusal) {
            $this->refuse(self::REASON_NOT_IGNORED, 'The observation to restore is not ignored.', $refusal);
        }

        return ['counts' => $this->listing->counts()];
    }

    /**
     * Undo a tracker the advising run declared and nobody reviewed; its observation waits again
     *
     * @param array<mixed> $body
     * @return array{counts: Counts}
     * @throws InvalidWizardRequestException
     * @throws \Magento\Framework\Exception\CouldNotDeleteException
     */
    public function undo(array $body): array
    {
        $trackerId = $this->request->trackerId($body);
        try {
            $this->decision->undo($trackerId);
        } catch (NoSuchEntityException $missing) {
            $this->refuse(self::REASON_UNKNOWN_TRACKER, 'The tracker to undo does not exist.', $missing);
        } catch (SuggestionReviewException $refusal) {
            $this->refuse(self::REASON_NOT_UNDOABLE, 'The tracker cannot be undone.', $refusal);
        } catch (TrackerRuleException $refusal) {
            $this->refuse(self::REASON_TRACKER_REFUSED, 'The tracker rules keep the tracker.', $refusal);
        }

        return ['counts' => $this->listing->counts()];
    }

    /**
     * Mark a tracker the advising run declared as reviewed by this person
     *
     * @param array<mixed> $body
     * @param string $actor the admin user's name
     * @return array{counts: Counts}
     * @throws InvalidWizardRequestException
     * @throws \Magento\Framework\Exception\CouldNotSaveException
     */
    public function review(array $body, string $actor): array
    {
        $trackerId = $this->request->trackerId($body);
        try {
            $this->decision->markReviewed($trackerId, $actor);
        } catch (NoSuchEntityException $missing) {
            $this->refuse(self::REASON_UNKNOWN_TRACKER, 'The tracker to review does not exist.', $missing);
        } catch (TrackerRuleException $refusal) {
            $this->refuse(self::REASON_TRACKER_REFUSED, 'The tracker rules refuse the review.', $refusal);
        }

        return ['counts' => $this->listing->counts()];
    }

    /**
     * Refuse the request with a reason the page words
     *
     * @param string $reason
     * @param string $message plain English for the log
     * @param \Throwable $previous
     * @return never
     * @throws InvalidWizardRequestException
     */
    private function refuse(string $reason, string $message, \Throwable $previous): never
    {
        throw new InvalidWizardRequestException($reason, $message, $previous);
    }
}
