<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How visitors chose over a period that ends today (UTC) and includes it
 *
 * Every figure rests on one basis, {@see self::getBasis()}: asked visits when visits were counted the whole period,
 * decisions otherwise. Test mode is not counted: decisions made in test mode and test visits never reach the
 * numbers this is made of.
 *
 * @api
 */
interface ChoiceOverviewInterface
{
    /**
     * The length of the period in days: 7, 30 or 90
     *
     * @return int
     */
    public function getDays(): int;

    /**
     * The period's first day, YYYY-MM-DD
     *
     * @return string
     */
    public function getFrom(): string;

    /**
     * The period's last day, today, YYYY-MM-DD
     *
     * @return string
     */
    public function getTo(): string;

    /**
     * The store view the figures are for; null when every store view is added up
     *
     * @return int|null
     */
    public function getStoreId(): ?int;

    /**
     * What the figures are counted against
     *
     * @return ChoiceBasis
     */
    public function getBasis(): ChoiceBasis;

    /**
     * When visit counting was last switched on, in unix seconds; null while it is off or the moment is unknown
     *
     * Read whatever the basis is, so the page can say since when visits are counted.
     *
     * @return int|null
     */
    public function getCountingSince(): ?int;

    /**
     * How the period's visitors chose, all together
     *
     * @return ChoiceSplitInterface
     */
    public function getSplit(): ChoiceSplitInterface;

    /**
     * Whether the period has numbers to show
     *
     * @return bool
     */
    public function hasNumbers(): bool;

    /**
     * The decisions with a choice (accept all, own choice, reject all) the category shares are counted against
     *
     * @return int
     */
    public function getCategoryBase(): int;

    /**
     * Each active optional category, in display order, with the share of the decisions with a choice that allowed it
     *
     * @return list<CategoryShareInterface>
     */
    public function getCategoryShares(): array;

    /**
     * The bars of the chart, oldest first: a day each over 7 and 30 days, an ISO week each over 90 days
     *
     * @return list<ChoiceBucketInterface>
     */
    public function getBuckets(): array;

    /**
     * One row per store view that has numbers in the period, by store view id; empty when one store view was asked
     *
     * @return list<StoreChoiceRowInterface>
     */
    public function getStoreRows(): array;
}
