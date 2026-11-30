<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Factory;

use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceStatus;
use Hryvinskyi\CookieConsent\Api\RuleSourceDescriptionFactoryInterface;

/**
 * Delegates to the generated factory of the rule source description contract
 */
class RuleSourceDescriptionFactoryAdapter implements RuleSourceDescriptionFactoryInterface
{
    /**
     * @param RuleSourceDescriptionInterfaceFactory $generated
     */
    public function __construct(private readonly RuleSourceDescriptionInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $label,
        RuleSourceStatus $status,
        string $categoryCode,
        string $reason,
        array $addresses,
        string $howItWorks = ''
    ): RuleSourceDescriptionInterface {
        return $this->generated->create([
            'label' => $label,
            'status' => $status,
            'categoryCode' => $categoryCode,
            'reason' => $reason,
            'addresses' => $addresses,
            'howItWorks' => $howItWorks,
        ]);
    }
}
