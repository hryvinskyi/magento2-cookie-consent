<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RuleActivityInterface;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\Data\RuleActivity;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\RuleActivityFactoryInterface;

/**
 * Creates the rule activity directly, as the generated factory would through the container
 */
class RuleActivityFactoryFake implements RuleActivityFactoryInterface
{
    public function create(
        int $ruleId,
        int $heldBack,
        float $share,
        ShareBasis $shareBasis,
        array $recent,
        bool $stale,
        ?string $likelyReplacement
    ): RuleActivityInterface {
        return new RuleActivity($ruleId, $heldBack, $share, $shareBasis, $recent, $stale, $likelyReplacement);
    }
}
