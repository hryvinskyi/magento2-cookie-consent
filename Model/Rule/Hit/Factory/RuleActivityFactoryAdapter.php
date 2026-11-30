<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit\Factory;

use Hryvinskyi\CookieConsent\Api\Data\RuleActivityInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleActivityInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\RuleActivityFactoryInterface;

/**
 * Delegates to the generated factory of the rule activity contract
 */
class RuleActivityFactoryAdapter implements RuleActivityFactoryInterface
{
    /**
     * @param RuleActivityInterfaceFactory $generated
     */
    public function __construct(private readonly RuleActivityInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        int $ruleId,
        int $heldBack,
        float $share,
        ShareBasis $shareBasis,
        array $recent,
        bool $stale,
        ?string $likelyReplacement
    ): RuleActivityInterface {
        return $this->generated->create([
            'ruleId' => $ruleId,
            'heldBack' => $heldBack,
            'share' => $share,
            'shareBasis' => $shareBasis,
            'recent' => $recent,
            'stale' => $stale,
            'likelyReplacement' => $likelyReplacement,
        ]);
    }
}
