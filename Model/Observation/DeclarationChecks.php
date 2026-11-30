<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTrackersInterface;

/**
 * What a person's declaration of a waiting observation checks before it creates anything
 *
 * The declared trackers are read from the table, not from a cache: the answer decides what is created.
 */
class DeclarationChecks
{
    /**
     * @param TrackerPatternFactoryInterface $patterns
     * @param DeclaredTrackersInterface $declared
     * @param TrackerMatcherFactoryInterface $matchers
     * @param TrackerRepositoryInterface $trackers
     */
    public function __construct(
        private readonly TrackerPatternFactoryInterface $patterns,
        private readonly DeclaredTrackersInterface $declared,
        private readonly TrackerMatcherFactoryInterface $matchers,
        private readonly TrackerRepositoryInterface $trackers
    ) {
    }

    /**
     * The stored tracker a declared pattern of the observation's kind already gives the observed name; null for none
     *
     * @param ObservationInterface $observation
     * @return TrackerInterface|null
     */
    public function declaredFor(ObservationInterface $observation): ?TrackerInterface
    {
        $match = $this->matchers->create($this->declared->all())
            ->match($observation->getName(), $observation->getStorageKind());

        return $match === null
            ? null
            : $this->trackers->find($match->getStorageKind(), $match->getPattern()->getValue());
    }

    /**
     * Whether the pattern is in the grammar and does not match the observed name
     *
     * A pattern outside the grammar is left to the tracker rules, which refuse it with their own reason when the
     * tracker is saved.
     *
     * @param string $pattern
     * @param string $name
     * @return bool
     */
    public function contradicts(string $pattern, string $name): bool
    {
        try {
            return !$this->patterns->create($pattern)->matches($name);
        } catch (InvalidPatternException) {
            return false;
        }
    }
}
