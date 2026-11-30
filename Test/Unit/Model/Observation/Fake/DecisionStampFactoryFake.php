<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake;

use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamp;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStampFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\DecisionStamps;
use Psr\Clock\ClockInterface;

/**
 * Builds the real decision stamp, as the container's factory would
 */
class DecisionStampFactoryFake implements DecisionStampFactoryInterface
{
    public function create(string $actor, int $decidedAt): DecisionStamp
    {
        return new DecisionStamp($actor, $decidedAt);
    }

    /**
     * The real stamping service over this factory and the clock
     */
    public static function stamps(?ClockInterface $clock = null): DecisionStamps
    {
        return new DecisionStamps(new self(), $clock ?? new ClockFake());
    }
}
