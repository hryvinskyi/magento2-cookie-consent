<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RulePatternInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;

/**
 * A blocking rule whose category code is in the grammar and whose stored rule id, when it has one, is positive
 */
class BlockingRuleData implements BlockingRuleDataInterface
{
    /**
     * @param CategoryCodeGrammarInterface $grammar
     * @param RulePatternInterface $pattern
     * @param string $categoryCode
     * @param string $label
     * @param int|null $ruleId the merchant's stored rule; null for a contributed rule
     * @param bool $placeholder
     * @param string $placeholderTitle
     * @param string $provider
     * @throws InvalidPatternException
     */
    public function __construct(
        CategoryCodeGrammarInterface $grammar,
        private readonly RulePatternInterface $pattern,
        private readonly string $categoryCode,
        private readonly string $label = '',
        private readonly ?int $ruleId = null,
        private readonly bool $placeholder = true,
        private readonly string $placeholderTitle = '',
        private readonly string $provider = ''
    ) {
        if (!$grammar->isValid($categoryCode)) {
            throw new InvalidPatternException(InvalidPatternReason::CategoryCode);
        }
        if ($ruleId !== null && $ruleId < 1) {
            throw new \InvalidArgumentException('A stored blocking rule id is positive.');
        }
    }

    /**
     * @inheritDoc
     */
    public function getPattern(): RulePatternInterface
    {
        return $this->pattern;
    }

    /**
     * @inheritDoc
     */
    public function getCategoryCode(): string
    {
        return $this->categoryCode;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @inheritDoc
     */
    public function getRuleId(): ?int
    {
        return $this->ruleId;
    }

    /**
     * @inheritDoc
     */
    public function hasPlaceholder(): bool
    {
        return $this->placeholder;
    }

    /**
     * @inheritDoc
     */
    public function getPlaceholderTitle(): string
    {
        return $this->placeholderTitle;
    }

    /**
     * @inheritDoc
     */
    public function getProvider(): string
    {
        return $this->provider;
    }
}
