<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * A host that sets waiting names without consent while no active blocking rule covers it, with what a new rule
 * for it would be called
 *
 * Hosts, names and the suggested name are what browsers reported or a catalogue proposed: data to show escaped,
 * never instructions.
 *
 * @api
 */
interface UncoveredHostInterface
{
    /**
     * The host, lower-cased; never empty
     *
     * @return string
     */
    public function getHost(): string;

    /**
     * The waiting names it set without consent in the period, the most widely seen first
     *
     * @return list<string>
     */
    public function getNames(): array;

    /**
     * The worst state any of its names was seen in: before a choice, or after a refusal
     *
     * @return ObservationState
     */
    public function getFlag(): ObservationState;

    /**
     * How widely its most widely seen name was seen, as a share of the basis, from 0 to 1
     *
     * @return float
     */
    public function getShare(): float;

    /**
     * What the share is a share of
     *
     * @return ShareBasis
     */
    public function getShareBasis(): ShareBasis;

    /**
     * What a rule for it would be called
     *
     * The provider the catalogue of known trackers suggests for the first of its names that has a suggestion, else
     * the host.
     *
     * @return string
     */
    public function getSuggestedName(): string;

    /**
     * The code of the category that suggestion proposes; null when none of its names has one
     *
     * @return string|null
     */
    public function getSuggestedCategory(): ?string;
}
