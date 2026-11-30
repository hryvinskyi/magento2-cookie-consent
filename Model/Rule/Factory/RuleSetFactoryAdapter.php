<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Factory;

use Hryvinskyi\CookieConsent\Api\RuleSetFactoryInterface;
use Hryvinskyi\CookieConsent\Api\RuleSetInterface;
use Hryvinskyi\CookieConsent\Api\RuleSetInterfaceFactory;

/**
 * Delegates to the generated factory of the rule set contract
 */
class RuleSetFactoryAdapter implements RuleSetFactoryInterface
{
    /**
     * @param RuleSetInterfaceFactory $generated
     */
    public function __construct(private readonly RuleSetInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(array $rules): RuleSetInterface
    {
        return $this->generated->create(['rules' => $rules]);
    }
}
