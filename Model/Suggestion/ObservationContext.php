<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\ObservationContextInterface;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;

/**
 * Finds the declared trackers that start like an observed name
 *
 * The candidates are the trackers whose pattern starts with the name's first three characters — any tracker that
 * qualifies does — read in one query; each is then measured by how many characters the literal part of its pattern
 * shares with the name. A stored pattern outside the grammar, which only a hand edit could store, is left out.
 */
class ObservationContext implements ObservationContextInterface
{
    /**
     * How many characters the name and a pattern's literal part must share at least
     */
    public const MIN_SHARED = 3;

    /**
     * @param SimilarTrackerRowsInterface $rows
     * @param TrackerPatternFactoryInterface $patterns
     */
    public function __construct(
        private readonly SimilarTrackerRowsInterface $rows,
        private readonly TrackerPatternFactoryInterface $patterns
    ) {
    }

    /**
     * @inheritDoc
     */
    public function similarTrackers(ObservationInterface $observation, int $limit = 5): array
    {
        $name = $observation->getName();
        if ($limit <= 0 || strlen($name) < self::MIN_SHARED) {
            return [];
        }

        $candidates = $this->rows->startingWith($observation->getStorageKind(), substr($name, 0, self::MIN_SHARED));
        $measured = [];
        foreach ($candidates as $tracker) {
            $shared = $this->shared($tracker, $name);
            if ($shared >= self::MIN_SHARED) {
                $measured[] = ['shared' => $shared, 'tracker' => $tracker];
            }
        }
        usort(
            $measured,
            static fn (array $one, array $other): int => [$other['shared'], $one['tracker']->getPattern()]
                <=> [$one['shared'], $other['tracker']->getPattern()]
        );

        return array_column(array_slice($measured, 0, $limit), 'tracker');
    }

    /**
     * How many characters the literal part of the tracker's pattern shares with the name, from the start
     *
     * @param TrackerInterface $tracker
     * @param string $name
     * @return int 0 when the pattern is outside the grammar
     */
    private function shared(TrackerInterface $tracker, string $name): int
    {
        try {
            $prefix = $this->patterns->create($tracker->getPattern())->getLiteralPrefix();
        } catch (InvalidPatternException) {
            return 0;
        }

        $length = min(strlen($prefix), strlen($name));
        $shared = 0;
        while ($shared < $length && $prefix[$shared] === $name[$shared]) {
            ++$shared;
        }

        return $shared;
    }
}
