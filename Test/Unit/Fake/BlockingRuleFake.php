<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;

/**
 * A stored blocking rule in memory, with the target and id it was given
 *
 * The pattern given at construction is its only pattern; withPatterns() gives it several.
 */
class BlockingRuleFake implements BlockingRuleInterface
{
    /**
     * @var list<string>
     */
    private array $patterns;

    /**
     * @var bool
     */
    private bool $placeholder = true;

    /**
     * @var string
     */
    private string $placeholderTitle = '';

    /**
     * @var string
     */
    private string $provider = '';

    public function __construct(
        private readonly RuleTarget $target,
        string $pattern,
        private string $categoryCode,
        private string $label = '',
        private bool $active = true,
        private readonly ?int $id = null,
        private readonly RuleOrigin $origin = RuleOrigin::Hand,
        private readonly ?int $createdAt = null
    ) {
        $this->patterns = [$pattern];
    }

    /**
     * The same rule with these patterns
     *
     * @param list<string> $patterns
     * @return $this
     */
    public function withPatterns(array $patterns): self
    {
        $this->patterns = $patterns;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTarget(): RuleTarget
    {
        return $this->target;
    }

    public function getPattern(): string
    {
        return $this->patterns[0] ?? '';
    }

    public function setPattern(string $pattern): BlockingRuleInterface
    {
        $this->patterns = [$pattern];

        return $this;
    }

    public function getPatterns(): array
    {
        return $this->patterns;
    }

    public function setPatterns(array $patterns): BlockingRuleInterface
    {
        $this->patterns = $patterns;

        return $this;
    }

    public function getCategoryCode(): string
    {
        return $this->categoryCode;
    }

    public function setCategoryCode(string $categoryCode): BlockingRuleInterface
    {
        $this->categoryCode = $categoryCode;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): BlockingRuleInterface
    {
        $this->label = $label;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): BlockingRuleInterface
    {
        $this->active = $active;

        return $this;
    }

    public function hasPlaceholder(): bool
    {
        return $this->placeholder;
    }

    public function setPlaceholder(bool $placeholder): BlockingRuleInterface
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function getPlaceholderTitle(): string
    {
        return $this->placeholderTitle;
    }

    public function setPlaceholderTitle(string $title): BlockingRuleInterface
    {
        $this->placeholderTitle = $title;

        return $this;
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function setProvider(string $provider): BlockingRuleInterface
    {
        $this->provider = $provider;

        return $this;
    }

    public function getOrigin(): RuleOrigin
    {
        return $this->origin;
    }

    public function getCreatedAt(): ?int
    {
        return $this->createdAt;
    }
}
