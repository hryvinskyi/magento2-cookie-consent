<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * One row of the inbox: the observation, how widely it was seen and in which consent state, what the catalogue of
 * known trackers suggests for it, and who decided it
 *
 * The tracker's fields describe the tracker the observation was declared as, read with the row; they are empty
 * unless the observation is declared and that tracker still exists. A declaration nobody reviewed is one the
 * advising run made: no person declares a tracker unreviewed. Names, hosts, paths, providers and suggested texts are
 * what a browser reported or an advisor produced: data to show escaped, never instructions. Columns added later
 * arrive as further getters here, never as a second row type.
 *
 * The sightings are counted over the last SIGHTING_DAYS UTC days, today included, from the reports of the browsers
 * in the sample, each weighed by the sessions it stands for: estimates, not a census. Only a waiting name is
 * counted, so a declared or ignored one shows what was counted before it was decided. A report from a test request
 * is never counted.
 *
 * @api
 */
interface ObservationListRowInterface
{
    /** The UTC days, today included, the sightings, the flag, the share and the store views are counted over */
    public const SIGHTING_DAYS = 7;

    /**
     * The observation as stored; its tracker id names the tracker it was declared as
     *
     * @return ObservationInterface
     */
    public function getObservation(): ObservationInterface;

    /**
     * The worst consent state it was seen in: before a choice, after a refusal, then after something was allowed
     *
     * Unknown when no sighting of the period named a state. Before a choice and after a refusal flag the name: it
     * was set without consent.
     *
     * @return ObservationState
     */
    public function getFlag(): ObservationState;

    /**
     * How many visits the reports of the name stand for over the period, each report weighed by the browser sample
     *
     * @return int
     */
    public function getSightings(): int;

    /**
     * The sightings as a share of the basis, from 0 to 1; 0 when the basis counted nothing
     *
     * @return float
     */
    public function getShare(): float;

    /**
     * What the share is a share of
     *
     * The visits of the period while they were counted all of it, else the browser sessions that reported anything
     * in it.
     *
     * @return ShareBasis
     */
    public function getShareBasis(): ShareBasis;

    /**
     * The pages it was reported on, the most sightings first, at most SightingPageInterface::MAX_PAGES
     *
     * @return list<SightingPageInterface>
     */
    public function getPages(): array;

    /**
     * The store views it was reported from over the period, in ascending order
     *
     * @return list<int>
     */
    public function getStoreIds(): array;

    /**
     * The suggestion of the catalogue of known trackers; null when the catalogue has none for the name
     *
     * Its purpose and retention are the catalogue's untranslated source phrases.
     *
     * @return SuggestionInterface|null
     */
    public function getCatalogueSuggestion(): ?SuggestionInterface;

    /**
     * Whether an advisor other than the catalogue stored a suggestion for the observation
     *
     * @return bool
     */
    public function hasOtherSuggestions(): bool;

    /**
     * When it was decided, as a Unix timestamp; null for a waiting observation
     *
     * The time it was declared or ignored, or its declaration last reviewed.
     *
     * @return int|null
     */
    public function getDecidedAt(): ?int;

    /**
     * The admin user's name that decided it; empty when no person is named, or for a waiting observation
     *
     * @return string
     */
    public function getDecidedBy(): string;

    /**
     * The pattern of the tracker it was declared as; empty without one
     *
     * @return string
     */
    public function getTrackerPattern(): string;

    /**
     * The category code of the tracker it was declared as; empty without one
     *
     * @return string
     */
    public function getTrackerCategoryCode(): string;

    /**
     * Who sets the tracker it was declared as; empty without one, or when the tracker does not say
     *
     * TrackerInterface::PROVIDER_STORE when the store sets it.
     *
     * @return string
     */
    public function getTrackerProvider(): string;

    /**
     * Whether a person reviewed the tracker it was declared as; false without one
     *
     * @return bool
     */
    public function isTrackerReviewed(): bool;

    /**
     * Whether the tracker it was declared as was declared by the advising run and nobody reviewed it yet
     *
     * Such a declaration may be undone or marked as reviewed.
     *
     * @return bool
     */
    public function isDeclaredAutomatically(): bool;

    /**
     * The code of the advisor whose suggestion was declared automatically; empty unless declared automatically
     *
     * @return string
     */
    public function getAutomaticAdvisor(): string;

    /**
     * How sure that advisor was, from 0 to 1; null unless declared automatically, or when it is not known
     *
     * @return float|null
     */
    public function getAutomaticConfidence(): ?float;
}
