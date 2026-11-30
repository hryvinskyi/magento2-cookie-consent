<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * The inbox's names per storage kind, in memory for the request and in the module's cache between requests
 *
 * In memory first, then the module's cache, then one query for every name of the kind. Each kind is one cache
 * entry under its own id, tagged with this reader's own tag, holding a small JSON document:
 * `{"v":1,"kind":"cookie","names":[["_ga","2026-11-13","browser","waiting"],…]}` — a list, not an object, so a
 * name made of digits stays a name. What comes back from the cache is parsed, never cast: a document of another
 * version or kind, with an entry that is not four strings, a day not spelled YYYY-MM-DD, or an evidence or a
 * status the module does not know, is ignored as a whole and the kind is read from the table again.
 *
 * What keeps it honest: the reporter notes every row it inserts, counts or deletes and stores the result at the
 * end of its call; a person's act, a classification and a pruning run forget everything, which also cleans this
 * reader's tag. Two requests that store at once can lose each other's notes; the loss costs the next report of
 * such a name a query and, for a deleted row, at most the rest of that day — every write the reporter makes is
 * conditional on what the table holds.
 *
 * @phpstan-import-type KnownName from KnownNamesInterface
 * @phpstan-import-type KnownRow from ObservationRowsInterface
 */
class KnownNames implements KnownNamesInterface, ResetAfterRequestInterface
{
    public const CACHE_ID_PREFIX = 'hryvinskyi_cookie_consent_observation_names_';
    public const CACHE_TAG = 'hryvinskyi_cookie_consent_observation_names';

    private const VERSION = 1;
    private const VERSION_KEY = 'v';
    private const KIND_KEY = 'kind';
    private const NAMES_KEY = 'names';

    /** Deep enough for the list of entries, and no deeper */
    private const DEPTH = 4;

    private const DAY = '/\A\d{4}-\d{2}-\d{2}\z/';

    /**
     * Storage kind value → name → what is known; a name of digits is held under an integer key
     *
     * @var array<string, array<array-key, KnownName>>
     */
    private array $names = [];

    /**
     * The storage kind values noted since the last store
     *
     * @var array<string, StorageKind>
     */
    private array $changed = [];

    /**
     * @param ObservationRowsInterface $rows
     * @param ConsentCacheInterface $cache
     */
    public function __construct(
        private readonly ObservationRowsInterface $rows,
        private readonly ConsentCacheInterface $cache
    ) {
    }

    /**
     * @inheritDoc
     */
    public function get(StorageKind $kind, string $name): ?array
    {
        return $this->of($kind)[$name] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function put(
        StorageKind $kind,
        string $name,
        string $day,
        Evidence $evidence,
        ObservationStatus $status
    ): void {
        $this->of($kind);
        $this->names[$kind->value][$name] = ['day' => $day, 'evidence' => $evidence, 'status' => $status];
        $this->changed[$kind->value] = $kind;
    }

    /**
     * @inheritDoc
     */
    public function remove(StorageKind $kind, string $name): void
    {
        $this->of($kind);
        if (isset($this->names[$kind->value][$name])) {
            unset($this->names[$kind->value][$name]);
            $this->changed[$kind->value] = $kind;
        }
    }

    /**
     * @inheritDoc
     */
    public function store(): void
    {
        $changed = $this->changed;
        $this->changed = [];
        foreach ($changed as $kind) {
            $document = $this->write($kind, $this->names[$kind->value] ?? []);
            if ($document !== null) {
                $this->cache->save($this->cacheId($kind), $document, [self::CACHE_TAG]);
            }
        }
    }

    /**
     * @inheritDoc
     */
    public function forget(): void
    {
        $this->names = [];
        $this->changed = [];
        $this->cache->cleanTags([self::CACHE_TAG]);
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->names = [];
        $this->changed = [];
    }

    /**
     * The names of the kind, read once per request
     *
     * A kind read from the table is noted as changed, so the caller's store keeps it for the next request.
     *
     * @param StorageKind $kind
     * @return array<array-key, KnownName>
     */
    private function of(StorageKind $kind): array
    {
        if (isset($this->names[$kind->value])) {
            return $this->names[$kind->value];
        }

        $document = $this->cache->load($this->cacheId($kind));
        $names = $document === null ? null : $this->read($kind, $document);
        if ($names === null) {
            $names = $this->fromRows($this->rows->known($kind));
            $this->changed[$kind->value] = $kind;
        }

        return $this->names[$kind->value] = $names;
    }

    /**
     * What the table's rows say; a row only a hand edit could produce is left out, and costs a query when reported
     *
     * @param list<KnownRow> $rows
     * @return array<array-key, KnownName>
     */
    private function fromRows(array $rows): array
    {
        $names = [];
        foreach ($rows as $row) {
            $known = $this->known($row['last_seen_on'], $row['evidence'], $row['status']);
            if ($known !== null) {
                $names[$row['name']] = $known;
            }
        }

        return $names;
    }

    /**
     * The document of a kind's names; null when it cannot be written as JSON
     *
     * @param StorageKind $kind
     * @param array<array-key,KnownName> $names
     * @return string|null
     */
    private function write(StorageKind $kind, array $names): ?string
    {
        $entries = [];
        foreach ($names as $name => $known) {
            $entries[] = [(string) $name, $known['day'], $known['evidence']->value, $known['status']->value];
        }

        try {
            return json_encode(
                [self::VERSION_KEY => self::VERSION, self::KIND_KEY => $kind->value, self::NAMES_KEY => $entries],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
            );
        } catch (\JsonException) {
            return null;
        }
    }

    /**
     * The names a document holds; null for anything that is not exactly a current document of the kind
     *
     * @param StorageKind $kind
     * @param string $document
     * @return array<array-key, KnownName>|null
     */
    private function read(StorageKind $kind, string $document): ?array
    {
        try {
            $data = json_decode($document, true, self::DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($data)
            || count($data) !== 3
            || ($data[self::VERSION_KEY] ?? null) !== self::VERSION
            || ($data[self::KIND_KEY] ?? null) !== $kind->value
            || !is_array($data[self::NAMES_KEY] ?? null)
            || !array_is_list($data[self::NAMES_KEY])
        ) {
            return null;
        }

        $names = [];
        foreach ($data[self::NAMES_KEY] as $entry) {
            if (!is_array($entry) || !array_is_list($entry) || count($entry) !== 4) {
                return null;
            }
            [$name, $day, $evidence, $status] = $entry;
            if (!is_string($name) || $name === '' || !is_string($day) || !is_string($evidence)
                || !is_string($status)
            ) {
                return null;
            }
            $known = $this->known($day, $evidence, $status);
            if ($known === null) {
                return null;
            }
            $names[$name] = $known;
        }

        return $names;
    }

    /**
     * What is known of a name, from its stored spelling; null when any part is not a value the module knows
     *
     * @param string $day
     * @param string $evidence
     * @param string $status
     * @return KnownName|null
     */
    private function known(string $day, string $evidence, string $status): ?array
    {
        $evidenceValue = Evidence::tryFrom($evidence);
        $statusValue = ObservationStatus::tryFrom($status);
        if ($evidenceValue === null || $statusValue === null || preg_match(self::DAY, $day) !== 1) {
            return null;
        }

        return ['day' => $day, 'evidence' => $evidenceValue, 'status' => $statusValue];
    }

    /**
     * The cache id of a kind's names
     *
     * @param StorageKind $kind
     * @return string
     */
    private function cacheId(StorageKind $kind): string
    {
        return self::CACHE_ID_PREFIX . $kind->value;
    }
}
