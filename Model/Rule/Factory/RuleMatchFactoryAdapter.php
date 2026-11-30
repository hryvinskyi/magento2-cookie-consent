<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Factory;

use Hryvinskyi\CookieConsent\Api\Data\RuleMatchInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleMatchInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\RuleMatchFactoryInterface;

/**
 * Delegates to the generated factory of the rule match contract
 */
class RuleMatchFactoryAdapter implements RuleMatchFactoryInterface
{
    /**
     * @param RuleMatchInterfaceFactory $generated
     */
    public function __construct(private readonly RuleMatchInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $categoryCode,
        string $label,
        ?int $ruleId = null,
        bool $placeholder = true,
        string $placeholderTitle = '',
        string $provider = ''
    ): RuleMatchInterface {
        return $this->generated->create([
            'categoryCode' => $categoryCode,
            'label' => $label,
            'ruleId' => $ruleId,
            'placeholder' => $placeholder,
            'placeholderTitle' => $placeholderTitle,
            'provider' => $provider,
        ]);
    }
}
