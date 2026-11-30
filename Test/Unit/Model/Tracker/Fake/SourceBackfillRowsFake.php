<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake;

use Hryvinskyi\CookieConsent\Model\Tracker\SourceBackfillRowsInterface;

/**
 * Trackers still of the default source, and the sources written to them
 */
class SourceBackfillRowsFake implements SourceBackfillRowsInterface
{
    /**
     * @var array<string, list<int>>
     */
    public array $filled = [];

    /**
     * @param list<array{tracker_id: int, origin: string, observed: bool}> $rows
     */
    public function __construct(private readonly array $rows)
    {
    }

    public function toFill(): array
    {
        return $this->rows;
    }

    public function fill(string $source, array $trackerIds): void
    {
        $this->filled[$source] = $trackerIds;
    }
}
