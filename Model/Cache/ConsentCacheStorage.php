<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cache;

use Hryvinskyi\CookieConsent\Model\Cache\Type\ConsentCache;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * The module's cache over its own cache type
 *
 * Every entry is kept under stamps: one of the type as a whole (ConsentCache::GENERATION_ID) and one of each tag it
 * carries, each a random token stored in an entry of its own. An entry is written as a line naming the stamps in
 * force when it was saved, a line break and the data; read back while any of those stamps has changed or is gone,
 * it is a miss. Cleaning a tag writes a new stamp for the tag, which outdates every entry carrying it and no other,
 * and then cleans the tag in the backend as well, which only frees space. Cleaning the whole type drops the type's
 * stamp, which outdates every entry.
 *
 * Why not the tag clean alone: the platform's cache frontend matches a tag clean against every tag of the entry's
 * scope, its shared frontend tag among them, and a backend whose tag index is a file rewritten without a lock loses
 * ids from that busy shared index when requests write at once. An entry missing from it outlives every clean until
 * the whole cache is flushed. Writing and reading a single entry by its id has no such index to lose.
 *
 * A stamp is read once a request and forgotten between requests, so a request that read an entry's stamps before
 * another request cleaned writes under the old ones, and what it keeps is never served. Every read asks for the
 * type's stamp first, so a request reading an empty cache knows it was empty. A missing stamp is written
 * on the first save that needs one; a request that found a stamp missing and sees one by the time it saves keeps
 * nothing, since a clean came in between. As with any cache cleaned by tag, a request that read its data before
 * another request's change and first asks for a stamp after that change's clean keeps what it read until the next
 * clean.
 *
 * The cache type is handed in lazily: building this object, which every policy change does, touches no cache
 * frontend until an entry is actually read, written or cleaned.
 */
class ConsentCacheStorage implements ConsentCacheInterface, ResetAfterRequestInterface
{
    /** What a stamp looks like: sixteen lower-case hexadecimal digits */
    private const STAMP = '/\A[0-9a-f]{16}\z/';

    /** How many random bytes a stamp is drawn from */
    private const STAMP_BYTES = 8;

    /** Deep enough for the line of stamps, and no deeper */
    private const HEADER_DEPTH = 2;

    private const SEPARATOR = "\n";

    /**
     * Cleaning mode that removes the entries carrying any of the given tags; the value every cache frontend of
     * Magento 2.4 accepts, whichever class of the platform names it
     */
    private const CLEANING_MODE_MATCHING_ANY_TAG = 'matchingAnyTag';

    /**
     * The stamps this request has read, by the id of their entry; null for one that is not stored
     *
     * @var array<string, string|null>
     */
    private array $stamps = [];

    /**
     * @param ConsentCache $cache
     */
    public function __construct(private readonly ConsentCache $cache)
    {
    }

    /**
     * @inheritDoc
     */
    public function load(string $id): ?string
    {
        $this->stamp(ConsentCache::GENERATION_ID);
        $data = $this->cache->load($id);
        $end = is_string($data) ? strpos($data, self::SEPARATOR) : false;
        if (!is_string($data) || $end === false) {
            return null;
        }
        $saved = $this->header(substr($data, 0, $end));
        if ($saved === null || !isset($saved[ConsentCache::GENERATION_ID])) {
            return null;
        }
        foreach ($saved as $stampId => $stamp) {
            if ($this->stamp($stampId) !== $stamp) {
                return null;
            }
        }

        return substr($data, $end + strlen(self::SEPARATOR));
    }

    /**
     * @inheritDoc
     */
    public function save(string $id, string $data, array $tags): void
    {
        $stamps = [];
        foreach ([ConsentCache::GENERATION_ID, ...array_map($this->stampId(...), $tags)] as $stampId) {
            $stamp = $this->stampToSaveUnder($stampId);
            if ($stamp === null) {
                return;
            }
            $stamps[$stampId] = $stamp;
        }
        try {
            $header = json_encode($stamps, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return;
        }
        $this->cache->save($header . self::SEPARATOR . $data, $id, $tags);
    }

    /**
     * @inheritDoc
     */
    public function cleanTags(array $tags): void
    {
        if ($tags === []) {
            return;
        }
        foreach ($tags as $tag) {
            $this->renew($this->stampId($tag));
        }
        $this->cache->clean(self::CLEANING_MODE_MATCHING_ANY_TAG, $tags);
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->stamps = [];
    }

    /**
     * The id of the entry holding a tag's stamp
     *
     * @param string $tag
     * @return string
     */
    private function stampId(string $tag): string
    {
        return ConsentCache::GENERATION_ID . '_' . sha1($tag);
    }

    /**
     * The stamps an entry names: each stamp's entry id to the stamp; null for a line that is not exactly that
     *
     * @param string $line
     * @return array<string, string>|null
     */
    private function header(string $line): ?array
    {
        try {
            $decoded = json_decode($line, true, self::HEADER_DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($decoded) || $decoded === []) {
            return null;
        }
        $stamps = [];
        foreach ($decoded as $stampId => $stamp) {
            if (!is_string($stampId) || !is_string($stamp)) {
                return null;
            }
            $stamps[$stampId] = $stamp;
        }

        return $stamps;
    }

    /**
     * The stamp in force, read once a request; null when none is stored, or what is stored is no stamp
     *
     * @param string $stampId
     * @return string|null
     */
    private function stamp(string $stampId): ?string
    {
        if (!array_key_exists($stampId, $this->stamps)) {
            $stored = $this->cache->load($stampId);
            $this->stamps[$stampId] = is_string($stored) && preg_match(self::STAMP, $stored) === 1 ? $stored : null;
        }

        return $this->stamps[$stampId];
    }

    /**
     * The stamp a save writes under: the one in force; a new one while there still is none; null when one appeared
     * since this request found it missing, for then a clean came after this request read it, and what it built may
     * predate the change
     *
     * @param string $stampId
     * @return string|null
     * @throws \Random\RandomException the system has no source of randomness
     */
    private function stampToSaveUnder(string $stampId): ?string
    {
        $knownMissing = array_key_exists($stampId, $this->stamps) && $this->stamps[$stampId] === null;
        $stamp = $this->stamp($stampId);
        if ($stamp !== null) {
            return $stamp;
        }
        $stored = $knownMissing ? $this->cache->load($stampId) : false;

        return is_string($stored) && $stored !== '' ? null : $this->renew($stampId);
    }

    /**
     * Store a new stamp, which outdates every entry saved under another one, and answer it
     *
     * @param string $stampId
     * @return string
     * @throws \Random\RandomException the system has no source of randomness
     */
    private function renew(string $stampId): string
    {
        $stamp = bin2hex(random_bytes(self::STAMP_BYTES));
        $this->cache->save($stamp, $stampId);
        $this->stamps[$stampId] = $stamp;

        return $stamp;
    }
}
