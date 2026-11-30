<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleReason;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The stored trackers with their texts
 *
 * Every write is checked by the tracker rules first, so a stored tracker always satisfies them. A save writes the
 * row and its texts in one transaction. A committed save or delete announces a policy change for every store: the
 * declaration is part of what a store shows. It raises no policy revision: a tracker does not change what a
 * visitor is asked to choose between.
 *
 * There is no list of every tracker with its texts: trackers can be thousands, and whatever needs all of them
 * needs less of each.
 *
 * @api
 */
interface TrackerRepositoryInterface
{
    /**
     * Store the tracker and its texts in one transaction
     *
     * @param TrackerInterface $tracker one the tracker factory created or this repository returned
     * @return TrackerInterface the tracker as stored, read again
     * @throws TrackerRuleException the rules refuse the save; a pattern another tracker of the kind took between
     *     the check and the write is refused as TrackerRuleReason::PatternTaken too
     * @throws CouldNotSaveException
     * @see TrackerRuleReason
     */
    public function save(TrackerInterface $tracker): TrackerInterface;

    /**
     * The tracker with this id, with its texts
     *
     * @param int $id
     * @return TrackerInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $id): TrackerInterface;

    /**
     * The tracker of this storage kind declared with exactly this pattern, with its texts
     *
     * The pattern is compared as it is written, case included; it is not matched against as a name.
     *
     * @param StorageKind $kind
     * @param string $pattern
     * @return TrackerInterface|null null when no tracker of the kind has the pattern
     */
    public function find(StorageKind $kind, string $pattern): ?TrackerInterface;

    /**
     * Delete the tracker with this id, and its texts
     *
     * @param int $id
     * @return void
     * @throws TrackerRuleException a required tracker is never deleted
     * @throws NoSuchEntityException
     * @throws CouldNotDeleteException
     */
    public function deleteById(int $id): void;
}
