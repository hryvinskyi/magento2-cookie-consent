<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\FlaggedHostInterface;
use Hryvinskyi\CookieConsent\Api\ObservationFlagsInterface;

/**
 * Answers the flagged hosts a test sets, and records the days each read asked for
 */
class ObservationFlagsFake implements ObservationFlagsInterface
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    /**
     * @param list<FlaggedHostInterface> $hosts
     */
    public function __construct(public array $hosts = [])
    {
    }

    public function flaggedWaiting(int $days): array
    {
        if ($days < 1 || $days > self::MAX_DAYS) {
            throw new \InvalidArgumentException('Out of range.');
        }
        $this->asked[] = $days;

        return $this->hosts;
    }
}
