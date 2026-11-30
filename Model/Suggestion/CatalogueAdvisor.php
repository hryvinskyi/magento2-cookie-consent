<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\AdviceFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\AdviceInterface;
use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Api\DeclaredTrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidSuggestionException;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisorInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherInterface;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTrackerSourcesInterface;

/**
 * The core's own advisor: it knows what the catalogues of known trackers know
 *
 * For an observation it finds the catalogue entry whose pattern matches the name for that storage kind, by the
 * tracker matcher's own precedence (an exact pattern before a wildcard, then the longest literal prefix), and
 * proposes it as the entry stands: its category, its pattern — a catalogue may propose a wildcard —, its provider
 * and link, its purpose and retention source phrases, confidence 1, not estimated. No entry matches: nothing. It
 * is never unavailable, and its answer costs nothing, so it has no attempt limit.
 *
 * The catalogues are read once per process and matched in memory; a catalogue that fails is left out and logged by
 * the catalogue pool. An entry the suggestion factory refuses is answered as nothing.
 */
class CatalogueAdvisor implements ObservationAdvisorInterface
{
    /**
     * @var TrackerMatcherInterface|null
     */
    private ?TrackerMatcherInterface $matcher = null;

    /**
     * Each catalogue entry, keyed by its storage kind and pattern
     *
     * @var array<string, KnownTrackerInterface>
     */
    private array $entries = [];

    /**
     * @param KnownTrackerSourcesInterface $sources
     * @param TrackerPatternFactoryInterface $patterns
     * @param DeclaredTrackerFactoryInterface $declaredTrackers
     * @param TrackerMatcherFactoryInterface $matchers
     * @param SuggestionFactoryInterface $suggestions
     * @param AdviceFactoryInterface $advice
     */
    public function __construct(
        private readonly KnownTrackerSourcesInterface $sources,
        private readonly TrackerPatternFactoryInterface $patterns,
        private readonly DeclaredTrackerFactoryInterface $declaredTrackers,
        private readonly TrackerMatcherFactoryInterface $matchers,
        private readonly SuggestionFactoryInterface $suggestions,
        private readonly AdviceFactoryInterface $advice
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return TrackerInterface::ORIGIN_CATALOG;
    }

    /**
     * @inheritDoc
     */
    public function getMaxAttempts(): int
    {
        return 0;
    }

    /**
     * @inheritDoc
     */
    public function advise(ObservationInterface $observation): AdviceInterface
    {
        $kind = $observation->getStorageKind();
        $match = $this->matcher()->match($observation->getName(), $kind);
        $entry = $match === null
            ? null
            : $this->entries[$this->key($kind->value, $match->getPattern()->getValue())] ?? null;
        if ($entry === null) {
            return $this->advice->nothing();
        }

        try {
            return $this->advice->suggested($this->suggestions->create(
                $observation,
                $this->getCode(),
                $entry->getCategoryCode(),
                $entry->getPattern(),
                1.0,
                false,
                $entry->getProvider(),
                $entry->getProviderUrl(),
                $entry->getPurposePhrase(),
                $entry->getRetentionPhrase()
            ));
        } catch (InvalidSuggestionException) {
            return $this->advice->nothing();
        }
    }

    /**
     * The matcher over every catalogue entry, built on first use
     *
     * @return TrackerMatcherInterface
     */
    private function matcher(): TrackerMatcherInterface
    {
        if ($this->matcher !== null) {
            return $this->matcher;
        }

        $declared = [];
        foreach ($this->sources->entries() as $entry) {
            try {
                $declared[] = $this->declaredTrackers->create(
                    $this->patterns->create($entry->getPattern()),
                    $entry->getStorageKind(),
                    $entry->getCategoryCode(),
                    $entry->isRequired()
                );
            } catch (InvalidPatternException) {
                continue;
            }
            $this->entries[$this->key($entry->getStorageKind()->value, $entry->getPattern())] = $entry;
        }

        return $this->matcher = $this->matchers->create($declared);
    }

    /**
     * The key of an entry: its storage kind and its pattern
     *
     * @param string $kind
     * @param string $pattern
     * @return string
     */
    private function key(string $kind, string $pattern): string
    {
        return $kind . ' ' . $pattern;
    }
}
