<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Moves declared trackers into the categories the trackers item asks for, each through the tracker repository
 *
 * Every tracker rule applies: a tracker the platform cannot work without stays in the essential category, so moving
 * it is refused (`required_locked`). A tracker already in the category is answered "already", a tracker that no
 * longer exists is refused as `unknown_tracker`. Moving a tracker never raises the policy revision.
 *
 * @phpstan-import-type CategoryEdit from TrackerEdits
 * @phpstan-type IdOutcome array{id: int, outcome: string, reason: string|null}
 */
class TrackerCategoryChanges
{
    /**
     * The reason of a row naming a tracker that does not exist
     */
    public const REASON_UNKNOWN_TRACKER = 'unknown_tracker';

    /**
     * @param TrackerRepositoryInterface $trackerRepository
     */
    public function __construct(private readonly TrackerRepositoryInterface $trackerRepository)
    {
    }

    /**
     * Store each change, one outcome per change in the order given
     *
     * @param list<CategoryEdit> $changes
     * @return list<IdOutcome>
     * @throws CouldNotSaveException a tracker could not be stored; the changes before it stay stored
     */
    public function apply(array $changes): array
    {
        $outcomes = [];
        foreach ($changes as $change) {
            $outcomes[] = ['id' => $change['id']] + $this->move($change['id'], $change['category']);
        }

        return $outcomes;
    }

    /**
     * Move one tracker
     *
     * @param int $id
     * @param string $category
     * @return array{outcome: string, reason: string|null}
     * @throws CouldNotSaveException
     */
    private function move(int $id, string $category): array
    {
        try {
            $tracker = $this->trackerRepository->getById($id);
        } catch (NoSuchEntityException) {
            return ['outcome' => RowOutcome::Refused->value, 'reason' => self::REASON_UNKNOWN_TRACKER];
        }
        if ($tracker->getCategoryCode() === $category) {
            return ['outcome' => RowOutcome::Already->value, 'reason' => null];
        }

        try {
            $this->trackerRepository->save($tracker->setCategoryCode($category));
        } catch (TrackerRuleException $refusal) {
            return ['outcome' => RowOutcome::Refused->value, 'reason' => $refusal->getReason()->value];
        }

        return ['outcome' => RowOutcome::Saved->value, 'reason' => null];
    }
}
