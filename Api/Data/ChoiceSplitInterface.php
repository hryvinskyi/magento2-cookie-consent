<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How the visitors of some stretch of time chose: the four parts of the split, their shares, and the privacy signal
 *
 * Under the visits basis the total is the visits that were asked, and "No choice" is what is left of them once the
 * three choices are taken away, never below zero; should the decisions outnumber the estimated asked visits, the
 * total is the decisions and "No choice" is zero. Under the decisions basis the total is the three choices added up
 * and "No choice" is always zero. Withdrawals and privacy-signal decisions are never part of the split.
 *
 * Shares are whole percentages. The four shares of the split are rounded together, so they add up to exactly 100
 * whenever there are numbers. The privacy-signal share is the signal decisions out of the total and the signal
 * decisions together. An empty total makes every share 0, and {@see self::hasNumbers()} false.
 *
 * @api
 */
interface ChoiceSplitInterface
{
    /**
     * What the split is counted against
     *
     * @return ChoiceBasis
     */
    public function getBasis(): ChoiceBasis;

    /**
     * The whole the four parts add up to: asked visits, or decisions with a choice
     *
     * @return int
     */
    public function getTotal(): int;

    /**
     * Decisions that accepted every category
     *
     * @return int
     */
    public function getAcceptAll(): int;

    /**
     * Decisions with a choice of the visitor's own
     *
     * @return int
     */
    public function getCustom(): int;

    /**
     * Decisions that refused every optional category
     *
     * @return int
     */
    public function getRejectAll(): int;

    /**
     * Asked visits that ended without a decision; always 0 under the decisions basis
     *
     * @return int
     */
    public function getNoChoice(): int;

    /**
     * The share of the decisions that accepted every category
     *
     * @return int whole percent of the total, 0 to 100
     */
    public function getAcceptAllShare(): int;

    /**
     * The share of the decisions with a choice of the visitor's own
     *
     * @return int whole percent of the total, 0 to 100
     */
    public function getCustomShare(): int;

    /**
     * The share of the decisions that refused every optional category
     *
     * @return int whole percent of the total, 0 to 100
     */
    public function getRejectAllShare(): int;

    /**
     * The share of the asked visits that ended without a decision
     *
     * @return int whole percent of the total, 0 to 100
     */
    public function getNoChoiceShare(): int;

    /**
     * Decisions the browser's privacy signal made
     *
     * @return int
     */
    public function getPrivacySignal(): int;

    /**
     * The privacy-signal decisions out of the total and those decisions together
     *
     * @return int whole percent, 0 to 100
     */
    public function getPrivacySignalShare(): int;

    /**
     * Whether the total is above zero
     *
     * @return bool
     */
    public function hasNumbers(): bool;
}
