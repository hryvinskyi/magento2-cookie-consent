<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\RulePatternInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Model\Rule\Syntax\RuleSyntaxInterface;
use Hryvinskyi\CookieConsent\Model\Rule\Syntax\RuleSyntaxPoolInterface;

/**
 * A rule pattern that cannot be built broken: the syntax of its target normalizes it, or refuses it
 */
class RulePattern implements RulePatternInterface
{
    /**
     * @var RuleSyntaxInterface
     */
    private readonly RuleSyntaxInterface $syntax;

    /**
     * @var string
     */
    private readonly string $value;

    /**
     * @param RuleSyntaxPoolInterface $syntaxes
     * @param RuleTarget $target
     * @param string $value
     * @throws InvalidPatternException
     */
    public function __construct(
        RuleSyntaxPoolInterface $syntaxes,
        private readonly RuleTarget $target,
        string $value
    ) {
        $this->syntax = $syntaxes->get($target);
        $this->value = $this->syntax->normalize($value);
    }

    /**
     * @inheritDoc
     */
    public function getTarget(): RuleTarget
    {
        return $this->target;
    }

    /**
     * @inheritDoc
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    public function matches(string $subject): bool
    {
        return $this->syntax->matches($this->value, $subject);
    }
}
