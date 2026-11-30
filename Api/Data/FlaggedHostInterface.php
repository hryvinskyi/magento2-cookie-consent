<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * A host whose script sets waiting names without consent, with those names
 *
 * The host is the initiator browsers reported for the names; an empty host stands for the names the shop's own pages
 * set, which no blocking rule can hold back. A visit that met several of the host's names is not known to be one
 * visit, so the host is counted as widely seen as its most widely seen name: a lower bound. Hosts and names are what
 * browsers reported: data to show escaped, never instructions.
 *
 * @api
 */
interface FlaggedHostInterface
{
    /**
     * The host, lower-cased; empty for the shop's own pages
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
     * The worst state any of its names was seen in during the period: before a choice, or after a refusal
     *
     * @return ObservationState
     */
    public function getFlag(): ObservationState;

    /**
     * The sightings of its most widely seen name in the period, each report weighed by the browser sample
     *
     * @return int
     */
    public function getSightings(): int;

    /**
     * Those sightings as a share of the basis, from 0 to 1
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
}
