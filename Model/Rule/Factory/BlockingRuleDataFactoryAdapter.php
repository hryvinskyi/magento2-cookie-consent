<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Factory;

use Hryvinskyi\CookieConsent\Api\BlockingRuleDataFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\RulePatternInterface;

/**
 * Delegates to the generated factory of the blocking rule contract
 */
class BlockingRuleDataFactoryAdapter implements BlockingRuleDataFactoryInterface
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
        string $label = ''
    ): BlockingRuleDataInterface {
        return $this->generated->create([
            'pattern' => $pattern,
            'categoryCode' => $categoryCode,
            'label' => $label,
        ]);
    }
}
