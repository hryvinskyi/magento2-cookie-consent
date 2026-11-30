<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\SimilarTrackerRowsInterface;

/**
 * The given trackers whose pattern starts with the prefix, whatever their kind; records each question
 */
class SimilarTrackerRowsFake implements SimilarTrackerRowsInterface
{
    /**
     * @var list<array{0: StorageKind, 1: string}>
     */
    public array $asked = [];

    /**
     * @param list<TrackerInterface> $trackers
     */
    public function __construct(private readonly array $trackers)
    {
    }

    public function startingWith(StorageKind $kind, string $prefix): array
    {
        $this->asked[] = [$kind, $prefix];

        return array_values(array_filter(
            $this->trackers,
            static fn (TrackerInterface $tracker): bool => str_starts_with($tracker->getPattern(), $prefix)
        ));
    }
}
