<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Factory;

use Hryvinskyi\CookieConsent\Api\Data\RulePatternInterface;
use Hryvinskyi\CookieConsent\Api\Data\RulePatternInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;

/**
 * Delegates to the generated factory of the rule pattern contract
 */
class RulePatternFactoryAdapter implements RulePatternFactoryInterface
{
    /**
     * @param RulePatternInterfaceFactory $generated
     */
    public function __construct(private readonly RulePatternInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(RuleTarget $target, string $value): RulePatternInterface
    {
        return $this->generated->create(['target' => $target, 'value' => $value]);
    }
}
