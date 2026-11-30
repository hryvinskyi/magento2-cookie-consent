<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * A blocking rule as a rule set reads it: what it recognises, which category gates what it recognises, and what a
 * held-back thing is called
 *
 * A merchant's stored rule with several patterns is one of these per pattern, each carrying the stored rule's id;
 * a contributed rule has no id. The placeholder fields concern a held-back embed only.
 *
 * @api
 */
interface BlockingRuleDataInterface
{
    /**
     * What the rule recognises
     *
     * @return RulePatternInterface
     */
    public function getPattern(): RulePatternInterface;

    /**
     * The code of the category that gates a matching script or embed, in the category-code grammar
     *
     * @return string
     */
    public function getCategoryCode(): string;

    /**
     * What the storefront calls the held-back thing, such as "Video": a stored rule's name; may be empty
     *
     * @return string
     */
    public function getLabel(): string;

    /**
     * The id of the merchant's stored rule this entry comes from; null for a contributed rule
     *
     * @return int|null
     */
    public function getRuleId(): ?int;

    /**
     * Whether a held-back embed is shown as a placeholder
     *
     * @return bool
     */
    public function hasPlaceholder(): bool;

    /**
     * What the placeholder calls the held-back embed; empty to use the label
     *
     * @return string
     */
    public function getPlaceholderTitle(): string;

    /**
     * Who serves what the rule holds back, named in the placeholder; may be empty
     *
     * @return string
     */
    public function getProvider(): string;
}
