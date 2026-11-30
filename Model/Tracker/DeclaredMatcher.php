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
use Hryvinskyi\CookieConsent\Api\DeclaredTrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherInterface;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Hryvinskyi\CookieConsent\Model\Cache\MemoInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * The declared trackers as a matcher, in memory for the request and in the module's cache between requests
 *
 * In memory first, then the module's cache, then one query for every tracker. The cache keeps one small JSON
 * document under its own id and tag: `{"v":1,"trackers":[["_ga*","cookie","statistics",false],…]}`. What comes
 * back from the cache is parsed, never cast: a document of another version, an entry that is not a pattern, a
 * storage kind, a category code and a flag, or one whose pattern or category code the grammars refuse, is ignored
 * as a whole and the trackers are read again.
 *
 * What keeps it honest: every committed tracker save or delete announces a policy change, and the change's flush
 * asks every memo to forget — this one drops its matcher and cleans its own tag.
 */
class DeclaredMatcher implements DeclaredMatcherInterface, MemoInterface, ResetAfterRequestInterface
{
    public const CACHE_ID = 'hryvinskyi_cookie_consent_observation_trackers';
    public const CACHE_TAG = 'hryvinskyi_cookie_consent_observation_trackers';

    private const VERSION = 1;
    private const VERSION_KEY = 'v';
    private const TRACKERS_KEY = 'trackers';

    /** Deep enough for the list of entries, and no deeper */
    private const DEPTH = 4;

    /**
     * @var TrackerMatcherInterface|null
     */
    private ?TrackerMatcherInterface $matcher = null;

    /**
     * @param DeclaredTrackersInterface $declared
     * @param TrackerPatternFactoryInterface $patterns
     * @param DeclaredTrackerFactoryInterface $declaredTrackers
     * @param TrackerMatcherFactoryInterface $matchers
     * @param ConsentCacheInterface $cache
     */
    public function __construct(
        private readonly DeclaredTrackersInterface $declared,
        private readonly TrackerPatternFactoryInterface $patterns,
        private readonly DeclaredTrackerFactoryInterface $declaredTrackers,
        private readonly TrackerMatcherFactoryInterface $matchers,
        private readonly ConsentCacheInterface $cache
    ) {
    }

    /**
     * @inheritDoc
     */
    public function matcher(): TrackerMatcherInterface
    {
        return $this->matcher ??= $this->matchers->create($this->cached() ?? $this->read());
    }

    /**
     * @inheritDoc
     */
    public function forget(): void
    {
        $this->matcher = null;
        $this->cache->cleanTags([self::CACHE_TAG]);
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->matcher = null;
    }

    /**
     * The declared trackers as the cache keeps them; null when it keeps none that parses
     *
     * @return list<DeclaredTrackerInterface>|null
     */
    private function cached(): ?array
    {
        $document = $this->cache->load(self::CACHE_ID);
        if ($document === null) {
            return null;
        }

        try {
            $data = json_decode($document, true, self::DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($data)
            || count($data) !== 2
            || ($data[self::VERSION_KEY] ?? null) !== self::VERSION
            || !is_array($data[self::TRACKERS_KEY] ?? null)
            || !array_is_list($data[self::TRACKERS_KEY])
        ) {
            return null;
        }

        $declared = [];
        foreach ($data[self::TRACKERS_KEY] as $entry) {
            $tracker = is_array($entry) ? $this->tracker($entry) : null;
            if ($tracker === null) {
                return null;
            }
            $declared[] = $tracker;
        }

        return $declared;
    }

    /**
     * One entry of a cached document as a declared tracker; null when it is not exactly one
     *
     * @param array<mixed> $entry
     * @return DeclaredTrackerInterface|null
     */
    private function tracker(array $entry): ?DeclaredTrackerInterface
    {
        if (!array_is_list($entry) || count($entry) !== 4) {
            return null;
        }
        [$pattern, $kind, $categoryCode, $required] = $entry;
        $storageKind = is_string($kind) ? StorageKind::tryFrom($kind) : null;
        if (!is_string($pattern) || $storageKind === null || !is_string($categoryCode) || !is_bool($required)) {
            return null;
        }

        try {
            return $this->declaredTrackers->create(
                $this->patterns->create($pattern),
                $storageKind,
                $categoryCode,
                $required
            );
        } catch (InvalidPatternException) {
            return null;
        }
    }

    /**
     * The declared trackers read from the table, kept in the cache for the next request
     *
     * @return list<DeclaredTrackerInterface>
     */
    private function read(): array
    {
        $declared = $this->declared->all();

        $entries = array_map(
            static fn (DeclaredTrackerInterface $tracker): array => [
                $tracker->getPattern()->getValue(),
                $tracker->getStorageKind()->value,
                $tracker->getCategoryCode(),
                $tracker->isRequired(),
            ],
            $declared
        );
        try {
            $document = json_encode(
                [self::VERSION_KEY => self::VERSION, self::TRACKERS_KEY => $entries],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
            );
            $this->cache->save(self::CACHE_ID, $document, [self::CACHE_TAG]);
        } catch (\JsonException) {
            return $declared;
        }

        return $declared;
    }
}
