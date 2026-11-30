<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake;

use Hryvinskyi\CookieConsent\Api\VisitStatisticsInterface;

/**
 * Visit statistics as a test sets them: whether counting covered every range, and the visits per day and kind
 *
 * Every question is recorded with its range.
 */
class VisitStatisticsFake implements VisitStatisticsInterface
{
    /**
     * @var list<string>
     */
    public array $asked = [];

    /**
     * @param bool $counted
     * @param array<string, array<string, int>> $perDay
     */
    public function __construct(public bool $counted = false, public array $perDay = [])
    {
    }

    public function countingSince(): ?int
    {
        $this->asked[] = 'since';

        return $this->counted ? 0 : null;
    }

    public function isCountedThroughout(string $from, string $to): bool
    {
        $this->asked[] = 'counted ' . $from . ' ' . $to;

        return $this->counted;
    }

    public function visitsPerDay(string $from, string $to, ?int $storeId = null): array
    {
        $this->asked[] = 'perDay ' . $from . ' ' . $to;

        return $this->perDay;
    }

    public function visitsPerStore(string $from, string $to): array
    {
        $this->asked[] = 'perStore ' . $from . ' ' . $to;

        return [];
    }
}
