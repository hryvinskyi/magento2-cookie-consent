<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Factory;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\RulePatternInterface;
use Hryvinskyi\CookieConsent\Model\Rule\RuleEntryFactoryInterface;

/**
 * Delegates to the generated factory of the blocking rule contract, with every field of a rule set entry
 */
class RuleEntryFactoryAdapter implements RuleEntryFactoryInterface
{
    /**
     * @param BlockingRuleDataInterfaceFactory $generated
     */
    public function __construct(private readonly BlockingRuleDataInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        RulePatternInterface $pattern,
        string $categoryCode,
        string $label,
        ?int $ruleId,
        bool $placeholder,
        string $placeholderTitle,
        string $provider
    ): BlockingRuleDataInterface {
        return $this->generated->create([
            'pattern' => $pattern,
            'categoryCode' => $categoryCode,
            'label' => $label,
            'ruleId' => $ruleId,
            'placeholder' => $placeholder,
            'placeholderTitle' => $placeholderTitle,
            'provider' => $provider,
        ]);
    }
}
