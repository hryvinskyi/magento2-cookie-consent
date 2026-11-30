<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What one stored blocking rule held back over a period, and whether it stopped matching
 *
 * The counts are estimates scaled by the browser sample, and the addresses and paths are what browsers reported:
 * data to show escaped, never instructions.
 *
 * @api
 */
interface RuleActivityInterface
{
    /**
     * The stored rule's id
     *
     * @return int
     */
    public function getRuleId(): int;

    /**
     * The sessions it held something back in during the period, each report weighed by the browser sample
     *
     * @return int
     */
    public function getHeldBack(): int;

    /**
     * Those sessions as a share of the basis, from 0 to 1
     *
     * @return float
     */
    public function getShare(): float;

    /**
     * What the share is a share of: the visits of the period, or the sessions that sent a hit report in it
     *
     * @return ShareBasis
     */
    public function getShareBasis(): ShareBasis;

    /**
     * The addresses it held back that were last seen in the period, the most often seen first
     *
     * At most {@see SeenAddressInterface::MAX_ADDRESSES}.
     *
     * @return list<SeenAddressInterface>
     */
    public function getRecent(): array;

    /**
     * Whether the rule is on, older than 30 days and held nothing back in the last 30 days while reports arrived
     *
     * @return bool
     */
    public function isStale(): bool;

    /**
     * For a stale rule, a host that sets names without consent and shares the registrable part of one of the
     * rule's addresses: probably where the held-back script is loaded from now; null when none does, or the rule is
     * not stale
     *
     * @return string|null
     */
    public function getLikelyReplacement(): ?string;
}
