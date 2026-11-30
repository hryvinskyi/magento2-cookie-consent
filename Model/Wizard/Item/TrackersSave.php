<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Magento\Framework\Exception\CouldNotSaveException;

/**
 * Saves the trackers item: moves declared trackers, declares the known ones chosen, declares the waiting names
 * classified — in that order — and answers one outcome per row with the item's new slice
 *
 * Every change sets a value or declares by key, so the same body sent again changes nothing and answers "already"
 * for every row. Nothing here raises the policy revision: asking every visitor again is the person's own call in the
 * Rules step. The answer is the slice with `outcomes`: `{"declared": [{"id", "outcome", "reason"}], "known":
 * [{"key", "outcome", "reason"}], "classify": [{"id", "outcome", "reason"}]}`, each list in the order of the body's.
 *
 * @phpstan-import-type DeclaredRow from TrackersSlice
 * @phpstan-import-type KnownRow from TrackersSlice
 * @phpstan-import-type WaitingRow from TrackersSlice
 * @phpstan-import-type IdOutcome from TrackerCategoryChanges
 * @phpstan-import-type KeyOutcome from KnownTrackerAdditions
 * @phpstan-type Outcomes array{declared: list<IdOutcome>, known: list<KeyOutcome>, classify: list<IdOutcome>}
 */
class TrackersSave
{
    /**
     * The reason a body that classifies names is refused with when no admin user can be named for it
     */
    public const REASON_ACTOR = 'actor';

    /**
     * @param TrackerEdits $edits
     * @param TrackerCategoryChanges $categoryChanges
     * @param KnownTrackerAdditions $knownAdditions
     * @param WaitingClassifications $classifications
     * @param TrackersSlice $slice
     */
    public function __construct(
        private readonly TrackerEdits $edits,
        private readonly TrackerCategoryChanges $categoryChanges,
        private readonly KnownTrackerAdditions $knownAdditions,
        private readonly WaitingClassifications $classifications,
        private readonly TrackersSlice $slice
    ) {
    }

    /**
     * Store what the body asks for and answer the new slice with an outcome per row
     *
     * @param array<mixed> $body the decoded request body
     * @param string $actor the acting admin user's name
     * @return array{
     *     declared: list<DeclaredRow>,
     *     known: list<KnownRow>,
     *     waiting: list<WaitingRow>,
     *     waitingTotal: int,
     *     outcomes: Outcomes
     * }
     * @throws InvalidWizardRequestException the body is not of the item's shape, or names are classified with no
     *     admin user to name for them
     * @throws CouldNotSaveException a change could not be stored; the request is safe to send again
     */
    public function save(array $body, string $actor): array
    {
        $edits = $this->edits->edits($body);
        if ($edits['classify'] !== [] && trim($actor) === '') {
            throw new InvalidWizardRequestException(
                self::REASON_ACTOR,
                'The trackers save classifies names, but no admin user can be named for them.'
            );
        }

        $outcomes = [
            'declared' => $this->categoryChanges->apply($edits['declared']),
            'known' => $this->knownAdditions->add($edits['known']),
            'classify' => $this->classifications->classify($edits['classify'], $actor),
        ];

        return $this->slice->state() + ['outcomes' => $outcomes];
    }
}
