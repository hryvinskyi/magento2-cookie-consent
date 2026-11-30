<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherInterface;

/**
 * Resolves a name in two steps: an exact pattern through a map, then the wildcard patterns in precedence order
 *
 * Both indexes are built once, per storage kind, when the matcher is created. Exact patterns are never scanned:
 * the first declared tracker of an exact pattern and kind is the one the map keeps. Wildcard patterns are sorted
 * by literal prefix length (longest first), then literal length (greatest first), then their value byte by byte;
 * the sort is stable, so of two equal patterns the one declared first wins, and the first that matches is the
 * answer.
 */
class TrackerMatcher implements TrackerMatcherInterface
{
    /**
     * Storage kind value → exact pattern → tracker
     *
     * @var array<string, array<string, DeclaredTrackerInterface>>
     */
    private readonly array $exact;

    /**
     * Storage kind value → wildcard trackers in precedence order
     *
     * @var array<string, list<DeclaredTrackerInterface>>
     */
    private readonly array $wildcards;

    /**
     * @param list<DeclaredTrackerInterface> $declared
     */
    public function __construct(array $declared)
    {
        $exact = [];
        $wildcards = [];
        foreach ($declared as $tracker) {
            $kind = $tracker->getStorageKind()->value;
            $pattern = $tracker->getPattern();
            if (!$pattern->isExact()) {
                $wildcards[$kind][] = $tracker;
                continue;
            }
            $exact[$kind][$pattern->getValue()] ??= $tracker;
        }

        foreach ($wildcards as $kind => $trackers) {
            usort($trackers, $this->precedes(...));
            $wildcards[$kind] = $trackers;
        }

        $this->exact = $exact;
        $this->wildcards = $wildcards;
    }

    /**
     * @inheritDoc
     */
    public function match(string $name, StorageKind $kind): ?DeclaredTrackerInterface
    {
        $exact = $this->exact[$kind->value][$name] ?? null;
        if ($exact !== null) {
            return $exact;
        }

        foreach ($this->wildcards[$kind->value] ?? [] as $tracker) {
            if ($tracker->getPattern()->matches($name)) {
                return $tracker;
            }
        }

        return null;
    }

    /**
     * Negative when the first tracker's pattern takes precedence over the second's
     *
     * @param DeclaredTrackerInterface $first
     * @param DeclaredTrackerInterface $second
     * @return int
     */
    private function precedes(DeclaredTrackerInterface $first, DeclaredTrackerInterface $second): int
    {
        $a = $first->getPattern();
        $b = $second->getPattern();

        return strlen($b->getLiteralPrefix()) <=> strlen($a->getLiteralPrefix())
            ?: $b->getLiteralLength() <=> $a->getLiteralLength()
            ?: strcmp($a->getValue(), $b->getValue());
    }
}
