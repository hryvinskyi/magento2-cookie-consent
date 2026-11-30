<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

/**
 * Creates decision stamps
 */
interface DecisionStampFactoryInterface
{
    /**
     * A decision stamp
     *
     * @param string $actor an admin user's name; empty when no person is named
     * @param int $decidedAt unix seconds
     * @return DecisionStamp
     * @throws \InvalidArgumentException the name or the time cannot be stamped
     */
    public function create(string $actor, int $decidedAt): DecisionStamp;
}
