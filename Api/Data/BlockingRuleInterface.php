<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * A blocking rule a merchant stored: a name, one or more addresses of scripts or embeds (or fragments of an inline
 * script's text) it recognises, and the category that holds back what it recognises until a visitor allows it
 *
 * The target and the origin are fixed when the rule is created, so the contract has no mutator for them. Nothing is
 * checked until the rule is saved through the repository, which stores each pattern as its target's grammar
 * normalises it (an address pattern's host lower-cased). The name, the placeholder title and the provider are plain
 * text; the name and the title are translated for each store the way any source phrase of the module is.
 *
 * @api
 */
interface BlockingRuleInterface
{
    /**
     * The row id, internal to this module; null until the rule is saved
     *
     * @return int|null
     */
    public function getId(): ?int;

    /**
     * What the rule is matched against
     *
     * @return RuleTarget
     */
    public function getTarget(): RuleTarget;

    /**
     * The first of the rule's patterns; empty when it has none
     *
     * For a caller that knows a rule by one address. A rule may have several: getPatterns() lists them all.
     *
     * @return string
     */
    public function getPattern(): string;

    /**
     * Replace every pattern of the rule with this one
     *
     * For a caller that knows a rule by one address: the rule's other patterns are dropped.
     *
     * @param string $pattern in the target's grammar
     * @return BlockingRuleInterface
     */
    public function setPattern(string $pattern): BlockingRuleInterface;

    /**
     * Every pattern of the rule, in the order it was given
     *
     * @return list<string>
     */
    public function getPatterns(): array;

    /**
     * Recognise these patterns instead
     *
     * @param list<string> $patterns from 1 to 10, each in the target's grammar, no two the same
     * @return BlockingRuleInterface
     */
    public function setPatterns(array $patterns): BlockingRuleInterface;

    /**
     * The code of the category that holds back what the rule recognises
     *
     * @return string
     */
    public function getCategoryCode(): string;

    /**
     * Hold back what the rule recognises behind another category
     *
     * @param string $categoryCode the code of an existing category, the essential one included
     * @return BlockingRuleInterface
     */
    public function setCategoryCode(string $categoryCode): BlockingRuleInterface;

    /**
     * The rule's name, such as "Example videos"; may be empty
     *
     * @return string
     */
    public function getLabel(): string;

    /**
     * Name the rule
     *
     * @param string $label at most 100 characters, without control characters; may be empty
     * @return BlockingRuleInterface
     */
    public function setLabel(string $label): BlockingRuleInterface;

    /**
     * Whether the rule takes part in what the storefront holds back
     *
     * @return bool
     */
    public function isActive(): bool;

    /**
     * Let the rule take part in what the storefront holds back, or keep it stored without effect
     *
     * @param bool $active
     * @return BlockingRuleInterface
     */
    public function setActive(bool $active): BlockingRuleInterface;

    /**
     * Whether an embed the rule holds back is shown as a placeholder; a script rule ignores it
     *
     * @return bool
     */
    public function hasPlaceholder(): bool;

    /**
     * Show a held-back embed as a placeholder, or leave its place empty
     *
     * @param bool $placeholder
     * @return BlockingRuleInterface
     */
    public function setPlaceholder(bool $placeholder): BlockingRuleInterface;

    /**
     * What the placeholder calls the held-back embed, such as "Example video"; empty to use the rule's name
     *
     * @return string
     */
    public function getPlaceholderTitle(): string;

    /**
     * Title the placeholder
     *
     * @param string $title at most 100 characters, without control characters; may be empty
     * @return BlockingRuleInterface
     */
    public function setPlaceholderTitle(string $title): BlockingRuleInterface;

    /**
     * Who serves what the rule holds back, such as "Example Video", named in the placeholder; may be empty
     *
     * @return string
     */
    public function getProvider(): string;

    /**
     * Name who serves what the rule holds back
     *
     * @param string $provider at most 100 characters, without control characters; may be empty
     * @return BlockingRuleInterface
     */
    public function setProvider(string $provider): BlockingRuleInterface;

    /**
     * How the rule came to be
     *
     * @return RuleOrigin
     */
    public function getOrigin(): RuleOrigin;

    /**
     * When the rule was stored, as a Unix timestamp; null until the rule is saved
     *
     * @return int|null
     */
    public function getCreatedAt(): ?int;
}
