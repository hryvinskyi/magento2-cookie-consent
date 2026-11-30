<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Fixture;

use Hryvinskyi\CookieConsent\Api\BlockingRuleDataFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;

/**
 * A rule source a test contributes to the pool, built the way a module's source builds its rules: through the
 * container's factory ports
 */
class ContributedRuleSource implements BlockingRuleSourceInterface
{
    /**
     * @param RulePatternFactoryInterface $patterns
     * @param BlockingRuleDataFactoryInterface $ruleData
     * @param string $code
     * @param list<array{0: string, 1: string, 2: string, 3: string}> $rules target value, pattern, category code,
     *     label
     */
    public function __construct(
        private readonly RulePatternFactoryInterface $patterns,
        private readonly BlockingRuleDataFactoryInterface $ruleData,
        private readonly string $code = 'contributed',
        private readonly array $rules = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function rules(int $storeId): array
    {
        $rules = [];
        foreach ($this->rules as [$target, $pattern, $categoryCode, $label]) {
            $rules[] = $this->ruleData->create(
                $this->patterns->create(RuleTarget::from($target), $pattern),
                $categoryCode,
                $label
            );
        }

        return $rules;
    }
}
