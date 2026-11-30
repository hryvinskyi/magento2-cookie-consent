<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Syntax;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;

/**
 * A map keyed by the rule target's value that holds exactly one syntax for every target
 *
 * The targets are a closed set, so a map that misses one, or names one that does not exist, is refused when the
 * pool is built rather than when the first rule of that target is read.
 */
class RuleSyntaxPool implements RuleSyntaxPoolInterface
{
    /**
     * @var array<string, RuleSyntaxInterface>
     */
    private readonly array $syntaxes;

    /**
     * @param array<string,RuleSyntaxInterface> $syntaxes keyed by rule target value
     */
    public function __construct(array $syntaxes)
    {
        $checked = [];
        foreach (RuleTarget::cases() as $target) {
            $checked[$target->value] = $syntaxes[$target->value]
                ?? throw new \InvalidArgumentException('No rule syntax for the target ' . $target->value);
        }
        if (count($syntaxes) !== count($checked)) {
            throw new \InvalidArgumentException('A rule syntax is mapped to a target that does not exist');
        }

        $this->syntaxes = $checked;
    }

    /**
     * @inheritDoc
     */
    public function get(RuleTarget $target): RuleSyntaxInterface
    {
        return $this->syntaxes[$target->value];
    }
}
