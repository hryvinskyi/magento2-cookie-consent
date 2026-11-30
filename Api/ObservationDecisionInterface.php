<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\DeclareOutcomeInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationDraftInterface;
use Hryvinskyi\CookieConsent\Api\Exception\ObservationRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\SuggestionReviewException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * What a person decides about observations on the admin page, each act stamped with who acted and when
 *
 * The actor is the acting admin user's name, never empty: an empty name stands for no person, so a person's act
 * that names nobody is refused with an \InvalidArgumentException before anything is read. A tracker is created only
 * through the tracker factory and saved only through the tracker repository, a rule only through the blocking rule
 * factory and repository, so every one of their rules applies. Each write announces a policy change as any tracker
 * or rule write does. After an act that changed the inbox, the reporter's known names are forgotten.
 *
 * @api
 */
interface ObservationDecisionInterface
{
    /**
     * Declare a waiting observation with what a person filled in
     *
     * In one transaction: the tracker is created as declared from an observation (source "observed", reviewed),
     * the observation becomes declared with the tracker's id and the stamp, and — when the draft holds back the host
     * and the observation has one — a script rule for the host is created, waiting for the same category (origin
     * "observed", named by the draft's provider or else the host). When a stored rule already has the host, or an
     * active one already holds back scripts from it, no rule is created and the outcome names that rule. When a
     * declared tracker already gives the name, nothing is created, the observation is removed and the outcome names
     * that tracker. Every refusal rolls back everything and is the outcome's result, not an exception.
     *
     * @param int $observationId
     * @param ObservationDraftInterface $draft
     * @param string $actor the admin user's name
     * @return DeclareOutcomeInterface
     * @throws CouldNotSaveException it could not be stored
     * @throws \InvalidArgumentException the actor is empty or cannot be stamped
     */
    public function declare(
        int $observationId,
        ObservationDraftInterface $draft,
        string $actor
    ): DeclareOutcomeInterface;

    /**
     * Declare several waiting observations in one category, each exactly by its observed name, without a rule
     *
     * Each in a transaction of its own: one refused or failed does not stop the others, and is reported as such.
     *
     * @param list<int> $observationIds
     * @param string $categoryCode
     * @param string $actor the admin user's name
     * @return list<DeclareOutcomeInterface> one for each id, in the order given
     * @throws \InvalidArgumentException the actor is empty or cannot be stamped
     */
    public function declareMany(array $observationIds, string $categoryCode, string $actor): array;

    /**
     * Ignore the observations among these that still wait, and bar each from automatic declaration for good
     *
     * An id that does not wait, or no longer exists, is passed over.
     *
     * @param list<int> $observationIds
     * @param string $actor the admin user's name
     * @return int how many were ignored
     * @throws CouldNotSaveException
     * @throws \InvalidArgumentException the actor is empty or cannot be stamped
     */
    public function ignore(array $observationIds, string $actor): int;

    /**
     * Put an ignored observation back to waiting, the stamp cleared; the bar from automatic declaration stays
     *
     * @param int $observationId
     * @return void
     * @throws NoSuchEntityException
     * @throws ObservationRuleException the observation is not ignored
     * @throws CouldNotSaveException
     */
    public function restore(int $observationId): void;

    /**
     * Undo a tracker the advising run declared and nobody reviewed
     *
     * The tracker is deleted, and its observation waits again, unstamped and barred from automatic declaration for
     * good, in one transaction.
     *
     * @param int $trackerId
     * @return void
     * @throws NoSuchEntityException the tracker does not exist
     * @throws SuggestionReviewException the tracker is reviewed, or no observation is declared as it
     * @throws TrackerRuleException
     * @throws CouldNotDeleteException
     * @throws \LogicException called in a storefront or web API request
     */
    public function undo(int $trackerId): void;

    /**
     * Mark a tracker as reviewed by this person, and stamp the observation declared as it with them and now
     *
     * In one transaction. A tracker already reviewed is left as it is. The observation stays in the inbox until the
     * prune removes it.
     *
     * @param int $trackerId
     * @param string $actor the admin user's name
     * @return void
     * @throws NoSuchEntityException the tracker does not exist
     * @throws TrackerRuleException
     * @throws CouldNotSaveException
     * @throws \InvalidArgumentException the actor is empty or cannot be stamped
     */
    public function markReviewed(int $trackerId, string $actor): void;
}
