<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api;

use Hryvinskyi\CookieConsent\Api\Data\ConsentInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;

/**
 * Says how a consent state applies now under a policy
 *
 * A state the policy validates is decided: its granted codes the policy still holds are allowed, plus the
 * essential code. Any other state is undecided: under a privacy signal only the essential code is allowed;
 * without one, every policy code when the model grants before a decision, else the essential code only.
 *
 * @api
 */
interface ConsentJudgeInterface
{
    /**
     * Judge a state
     *
     * @param PolicyInterface $policy
     * @param ConsentStateInterface $state
     * @param int $now unix seconds
     * @param bool $privacySignal whether the browser sent a privacy signal the store applies
     * @return ConsentInterface
     */
    public function judge(
        PolicyInterface $policy,
        ConsentStateInterface $state,
        int $now,
        bool $privacySignal
    ): ConsentInterface;
}
