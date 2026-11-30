<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * The answer of a rule set: the category that gates a subject, what the storefront calls it, and the rule that won
 *
 * @api
 */
interface RuleMatchInterface
{
    /**
     * The code of the gating category, in the category-code grammar
     *
     * @return string
     */
    public function getCategoryCode(): string;

    /**
     * The label of the winning rule; may be empty
     *
     * @return string
     */
    public function getLabel(): string;

    /**
     * The id of the merchant's stored rule that won; null when a contributed rule won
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
     * Who serves what the winning rule holds back; may be empty
     *
     * @return string
     */
    public function getProvider(): string;
}
