<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\TrackerEditingInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Runs the Declaration page's tracker writes and answers each the same way
 *
 * Every body names the scope whose texts the page shows (`store`). The answer is the trackers as that scope lists
 * them after the write with what changed since the revision, the id of the tracker written (null for a remove and
 * after a refusal), and the refusal, if any: `{"trackers", "changes", "lifetimeDays", "id", "refused"}`. A write the
 * rules refuse is part of the answer, not a failure: `refused` is `{"reason", "patternReason"}`, the reason one of the
 * tracker rules' (`pattern_taken`, `kind_changed`…) or `unknown_tracker`, and `patternReason` why a pattern is outside
 * the grammar (`empty`, `character`…), else null. The page words the reason. A body of the wrong shape is refused
 * whole and answers 400.
 *
 * @phpstan-import-type Listing from TrackerListing
 * @phpstan-type Refusal array{reason: string, patternReason: string|null}
 * @phpstan-type Answer array{trackers: Listing['trackers'], changes: Listing['changes'], lifetimeDays: int,
 *     id: int|null, refused: Refusal|null}
 */
class TrackerWrites
{
    /** The reason a write names a tracker that is not stored */
    public const UNKNOWN_TRACKER = 'unknown_tracker';

    /**
     * @param TrackerEditingInterface $editing
     * @param TrackerListing $listing
     * @param TrackerRequest $trackerRequest
     * @param DeclarationRequest $request
     */
    public function __construct(
        private readonly TrackerEditingInterface $editing,
        private readonly TrackerListing $listing,
        private readonly TrackerRequest $trackerRequest,
        private readonly DeclarationRequest $request
    ) {
    }

    /**
     * Declare a tracker, or change one: `{"store", "id", "pattern", "kind", "category", "provider", "providerUrl",
     * "purpose", "retention"}`
     *
     * @param array<mixed> $body
     * @return Answer
     * @throws InvalidWizardRequestException
     */
    public function save(array $body): array
    {
        $store = $this->request->store($body);
        $id = $this->trackerRequest->idOrNull($body);
        $draft = $this->trackerRequest->draft($body);

        return $this->answer(
            $store,
            fn (): ?int => $id === null
                ? $this->editing->add($draft, $store)->getId()
                : $this->editing->update($id, $draft, $store)->getId()
        );
    }

    /**
     * Remove a tracker from the declaration: `{"store", "id"}`
     *
     * @param array<mixed> $body
     * @return Answer
     * @throws InvalidWizardRequestException
     */
    public function remove(array $body): array
    {
        $store = $this->request->store($body);
        $id = $this->trackerRequest->id($body);

        return $this->answer($store, function () use ($id): ?int {
            $this->editing->remove($id);

            return null;
        });
    }

    /**
     * Run a write and answer the trackers after it, with its refusal if it was refused
     *
     * @param int $storeId the scope the trackers are listed for
     * @param callable():(int|null) $write returns the id of the tracker written
     * @return Answer
     */
    private function answer(int $storeId, callable $write): array
    {
        $id = null;
        $refused = null;
        try {
            $id = $write();
        } catch (TrackerRuleException $refusal) {
            $refused = [
                'reason' => $refusal->getReason()->value,
                'patternReason' => $refusal->getPatternReason()?->value,
            ];
        } catch (NoSuchEntityException) {
            $refused = ['reason' => self::UNKNOWN_TRACKER, 'patternReason' => null];
        }

        return $this->listing->of($storeId) + ['id' => $id, 'refused' => $refused];
    }
}
