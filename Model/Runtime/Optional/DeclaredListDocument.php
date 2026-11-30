<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\Data\DeclaredTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;

/**
 * The declared list's entries, and the small JSON document the cache keeps of them
 *
 * An entry is `[pattern, kind, category code]` for a tracker of a kind a script can see; the other kinds have
 * none. The document, version 1: `{"v":1,"trackers":[["form_key","cookie","necessary"],…]}`. What comes back from
 * a cache is parsed, never cast: a document that is not exactly that shape — another version, a key missing or
 * added, an entry that is not three strings, a kind a script cannot see, a pattern or a category code its grammar
 * refuses — reads as nothing, and the caller builds the list again.
 */
class DeclaredListDocument
{
    public const VERSION = 1;

    /** The storage kinds a script on the page can see */
    public const BROWSER_KINDS = [StorageKind::Cookie, StorageKind::LocalStorage, StorageKind::SessionStorage];

    private const VERSION_KEY = 'v';
    private const TRACKERS_KEY = 'trackers';
    private const KEYS = [self::TRACKERS_KEY, self::VERSION_KEY];

    /** The document, its list, each entry and its strings: deep enough, and no deeper */
    private const DEPTH = 4;

    /**
     * @param TrackerPatternFactoryInterface $patterns
     * @param CategoryCodeGrammarInterface $codes
     */
    public function __construct(
        private readonly TrackerPatternFactoryInterface $patterns,
        private readonly CategoryCodeGrammarInterface $codes
    ) {
    }

    /**
     * The entry of a declared tracker; null for a kind a script cannot see
     *
     * @param DeclaredTrackerInterface $tracker
     * @return array{string, string, string}|null
     */
    public function entry(DeclaredTrackerInterface $tracker): ?array
    {
        if (!in_array($tracker->getStorageKind(), self::BROWSER_KINDS, true)) {
            return null;
        }

        return [
            $tracker->getPattern()->getValue(),
            $tracker->getStorageKind()->value,
            $tracker->getCategoryCode(),
        ];
    }

    /**
     * The document of the entries; null when they cannot be written as JSON
     *
     * @param list<array{string,string,string}> $entries
     * @return string|null
     */
    public function write(array $entries): ?string
    {
        try {
            return json_encode(
                [self::VERSION_KEY => self::VERSION, self::TRACKERS_KEY => $entries],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
        } catch (\JsonException) {
            return null;
        }
    }

    /**
     * The entries a document holds; null for anything that is not exactly a current document
     *
     * @param string $document
     * @return list<array{string, string, string}>|null
     */
    public function read(string $document): ?array
    {
        try {
            $data = json_decode($document, true, self::DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($data)
            || !$this->hasExactly($data, self::KEYS)
            || $data[self::VERSION_KEY] !== self::VERSION
            || !is_array($data[self::TRACKERS_KEY])
            || !array_is_list($data[self::TRACKERS_KEY])
        ) {
            return null;
        }

        $entries = [];
        foreach ($data[self::TRACKERS_KEY] as $item) {
            $entry = $this->parsed($item);
            if ($entry === null) {
                return null;
            }
            $entries[] = $entry;
        }

        return $entries;
    }

    /**
     * One cached entry; null when it is not exactly a valid one
     *
     * @param mixed $item
     * @return array{string, string, string}|null
     */
    private function parsed(mixed $item): ?array
    {
        if (!is_array($item) || !array_is_list($item) || count($item) !== 3) {
            return null;
        }
        [$pattern, $kind, $code] = $item;
        if (!is_string($pattern) || !is_string($kind) || !is_string($code)) {
            return null;
        }
        $storageKind = StorageKind::tryFrom($kind);
        if ($storageKind === null
            || !in_array($storageKind, self::BROWSER_KINDS, true)
            || !$this->codes->isValid($code)
        ) {
            return null;
        }

        try {
            return [$this->patterns->create($pattern)->getValue(), $kind, $code];
        } catch (InvalidPatternException) {
            return null;
        }
    }

    /**
     * Whether an array holds exactly these keys, no more and no fewer
     *
     * @param array<mixed> $data
     * @param list<string> $keys sorted
     * @return bool
     */
    private function hasExactly(array $data, array $keys): bool
    {
        $actual = array_map('strval', array_keys($data));
        sort($actual);

        return $actual === $keys;
    }
}
