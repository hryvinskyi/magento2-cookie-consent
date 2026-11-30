<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\ObservationRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\ObservationRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * What a person does with an observation in the inbox
 *
 * Each act starts from one status and refuses an observation in any other (ObservationRuleReason::Status). A
 * tracker is never created here other than through the tracker factory and the tracker repository, so every
 * tracker rule applies to a classification as it does to any other save.
 *
 * @api
 */
interface ObservationInboxInterface
{
    /**
     * Declare a waiting observation as a tracker of its storage kind, typed by a person
     *
     * The pattern must match the observed name. The tracker is of source "observed": the shop saw the name before a
     * person declared it. The tracker is saved through the tracker repository, and the
     * observation becomes declared with that tracker's id, both in one transaction: a refused save leaves the
     * observation waiting and stores no tracker. When a declared tracker already matches the name, nothing is
     * created: the observation is removed and that tracker is returned.
     *
     * @param int $id
     * @param string $categoryCode
     * @param string $pattern in the tracker-pattern grammar
     * @return TrackerInterface the tracker as stored
     * @throws NoSuchEntityException
     * @throws ObservationRuleException ObservationRuleReason::Status or ObservationRuleReason::PatternMismatch
     * @throws TrackerRuleException the tracker rules refuse the tracker, with their own reason
     * @throws CouldNotSaveException
     * @see ObservationRuleReason
     * @see ObservationStatus::Waiting
     */
    public function classify(int $id, string $categoryCode, string $pattern): TrackerInterface;

    /**
     * Ignore a waiting observation, and bar it from automatic declaration for good
     *
     * Its sightings still count; it stays out of the count the inbox is capped by, and is kept as part of the
     * list of ignored names.
     *
     * @param int $id
     * @return void
     * @throws NoSuchEntityException
     * @throws ObservationRuleException ObservationRuleReason::Status
     * @throws CouldNotSaveException
     */
    public function ignore(int $id): void;

    /**
     * Put an ignored observation back to waiting; the bar from automatic declaration stays
     *
     * @param int $id
     * @return void
     * @throws NoSuchEntityException
     * @throws ObservationRuleException ObservationRuleReason::Status
     * @throws CouldNotSaveException
     */
    public function restore(int $id): void;
}
