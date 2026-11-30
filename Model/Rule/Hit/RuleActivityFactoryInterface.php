<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\Data\RuleActivityInterface;
use Hryvinskyi\CookieConsent\Api\Data\SeenAddressInterface;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;

/**
 * Creates the activity of a stored rule
 */
interface RuleActivityFactoryInterface
{
    /**
     * The activity of one rule over a period
     *
     * @param int $ruleId
     * @param int $heldBack
     * @param float $share
     * @param ShareBasis $shareBasis
     * @param list<SeenAddressInterface> $recent
     * @param bool $stale
     * @param string|null $likelyReplacement
     * @return RuleActivityInterface
     */
    public function create(
        int $ruleId,
        int $heldBack,
        float $share,
        ShareBasis $shareBasis,
        array $recent,
        bool $stale,
        ?string $likelyReplacement
    ): RuleActivityInterface;
}
