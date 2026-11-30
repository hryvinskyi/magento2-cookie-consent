<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\TrackerDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\TrackerRuleException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * What a person does to the declared trackers one change at a time, in the declaration editor
 *
 * Each call is one write of the tracker repository, so the tracker rules judge it and it is stored in one
 * transaction, or not at all. `$storeId` names the scope whose texts the draft's purpose and retention are: 0 writes
 * the default texts, a store view writes its own, and a store view whose two texts are both empty loses its text and
 * shows the default one. A tracker added here is of source "hand".
 *
 * @api
 */
interface TrackerEditingInterface
{
    /**
     * Declare a new tracker a person typed
     *
     * @param TrackerDraftInterface $draft
     * @param int $storeId a store view, or 0 for the default texts
     * @return TrackerInterface the tracker as stored
     * @throws TrackerRuleException the rules refuse it: a pattern outside the grammar (the empty one included), one
     *     another tracker of the kind has, or an unknown category
     * @throws CouldNotSaveException
     */
    public function add(TrackerDraftInterface $draft, int $storeId): TrackerInterface;

    /**
     * Change what a person may change of a declared tracker
     *
     * The storage kind never changes, and a required tracker (one the platform cannot work without) keeps its
     * pattern, category and provider: only its texts are the person's. A default text typed exactly as the tracker's
     * source phrase stays the phrase, so the storefronts keep translating it.
     *
     * @param int $id
     * @param TrackerDraftInterface $draft
     * @param int $storeId a store view, or 0 for the default texts
     * @return TrackerInterface the tracker as stored
     * @throws NoSuchEntityException
     * @throws TrackerRuleException the kind differs from the stored one (`kind_changed`), a required tracker's fixed
     *     field differs (`required_locked`), or the rules refuse it
     * @throws CouldNotSaveException
     */
    public function update(int $id, TrackerDraftInterface $draft, int $storeId): TrackerInterface;

    /**
     * Remove a tracker from the declaration
     *
     * @param int $id
     * @return void
     * @throws NoSuchEntityException
     * @throws TrackerRuleException a required tracker is never removed (`required_locked`)
     * @throws CouldNotDeleteException
     */
    public function remove(int $id): void;
}
