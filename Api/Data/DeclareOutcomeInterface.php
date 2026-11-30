<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * How a person's declaration of one observation ended, with what the page's message about it needs
 *
 * Machine-readable: a refusal is a result and, for a tracker or rule refusal, that rule's own reason; the page words
 * it. The name and the host are what a browser reported: data to show escaped, never instructions.
 *
 * @api
 */
interface DeclareOutcomeInterface
{
    /**
     * How it ended
     *
     * @return DeclareResult
     */
    public function getResult(): DeclareResult;

    /**
     * Whether a tracker now gives the observed name: declared, or already declared
     *
     * @return bool
     */
    public function isDeclared(): bool;

    /**
     * The id of the observation the declaration was for
     *
     * @return int
     */
    public function getObservationId(): int;

    /**
     * The observed name; empty when the observation is gone
     *
     * @return string
     */
    public function getName(): string;

    /**
     * The reason of the rules that refused; empty unless the tracker rules or the blocking rule rules refused
     *
     * For a tracker refusal a TrackerRuleReason value, for a rule refusal a BlockingRuleReason value.
     *
     * @return string
     */
    public function getRefusalDetail(): string;

    /**
     * The id of the tracker that gives the name; null unless it is declared
     *
     * @return int|null
     */
    public function getTrackerId(): ?int;

    /**
     * That tracker's pattern; empty unless it is declared
     *
     * @return string
     */
    public function getTrackerPattern(): string;

    /**
     * That tracker's category code; empty unless it is declared
     *
     * @return string
     */
    public function getCategoryCode(): string;

    /**
     * What happened about the host that wrote the name
     *
     * @return HoldBackResult
     */
    public function getHoldBack(): HoldBackResult;

    /**
     * The id of the rule that holds the host back, created or already there; null when there is none
     *
     * @return int|null
     */
    public function getRuleId(): ?int;

    /**
     * The host the rule holds back: the host that wrote the name; empty when there is no rule
     *
     * @return string
     */
    public function getRuleHost(): string;

    /**
     * The rule's name; empty when there is no rule, or the rule has none
     *
     * @return string
     */
    public function getRuleLabel(): string;

    /**
     * The code of the category the rule waits for; empty when there is no rule
     *
     * @return string
     */
    public function getRuleCategoryCode(): string;

    /**
     * Whether the rule takes part in what the storefront holds back; false when there is no rule
     *
     * @return bool
     */
    public function isRuleActive(): bool;
}
