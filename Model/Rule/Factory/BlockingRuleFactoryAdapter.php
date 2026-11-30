<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Factory;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Model\Rule\BlockingRule;

/**
 * Delegates to the generated factory of the stored blocking rule contract, with the rule's row data
 */
class BlockingRuleFactoryAdapter implements BlockingRuleFactoryInterface
{
    /**
     * @param BlockingRuleInterfaceFactory $generated
     */
    public function __construct(private readonly BlockingRuleInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        RuleTarget $target,
        string $pattern,
        string $categoryCode,
        string $label = '',
        bool $active = true,
        RuleOrigin $origin = RuleOrigin::Hand
    ): BlockingRuleInterface {
        return $this->generated->create([
            'data' => [
                BlockingRule::TARGET => $target->value,
                BlockingRule::PATTERNS => [$pattern],
                BlockingRule::CATEGORY_CODE => $categoryCode,
                BlockingRule::LABEL => $label,
                BlockingRule::IS_ACTIVE => (int) $active,
                BlockingRule::HAS_PLACEHOLDER => 1,
                BlockingRule::PLACEHOLDER_TITLE => '',
                BlockingRule::PROVIDER => '',
                BlockingRule::ORIGIN => $origin->value,
            ],
        ]);
    }
}
