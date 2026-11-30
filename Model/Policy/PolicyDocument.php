<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Policy;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotHash;

/**
 * Writes a policy as the small JSON document the cache keeps, and reads one back
 *
 * The document, version 2: the policy's content as PolicyFields writes it, with the version and the policy hash
 * beside it — `{"v":2,"hash":"<64 hex>","model":"opt_in","revision":1,"lifetime":31536000,"categories":[…]}`.
 * What comes back from a cache is parsed, never cast: a document that is not exactly that shape — another version
 * (an entry an earlier version of the module wrote, without a hash, among them), a key missing or added, a value
 * of another type, a hash not spelled as one — or one that does not make a valid policy reads as nothing, and the
 * caller builds the policy again.
 */
class PolicyDocument
{
    public const VERSION = 2;

    private const VERSION_KEY = 'v';
    private const HASH_KEY = 'hash';

    /** Deep enough for the categories' fields, and no deeper */
    private const DEPTH = 4;

    /**
     * @param PolicyFields $fields
     * @param SnapshotHash $hash
     */
    public function __construct(
        private readonly PolicyFields $fields,
        private readonly SnapshotHash $hash
    ) {
    }

    /**
     * The document of a policy; null when it has no hash or its text cannot be written as JSON (it is not UTF-8)
     *
     * @param PolicyInterface $policy
     * @return string|null
     */
    public function write(PolicyInterface $policy): ?string
    {
        if (!$this->hash->isValid($policy->getHash())) {
            return null;
        }

        try {
            return json_encode(
                [self::VERSION_KEY => self::VERSION, self::HASH_KEY => $policy->getHash()]
                    + $this->fields->write($policy),
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
        } catch (\JsonException) {
            return null;
        }
    }

    /**
     * The policy a document holds, with its hash; null for anything that is not exactly a current document
     *
     * @param string $document
     * @return PolicyInterface|null
     */
    public function read(string $document): ?PolicyInterface
    {
        try {
            $data = json_decode($document, true, self::DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($data)
            || ($data[self::VERSION_KEY] ?? null) !== self::VERSION
            || !is_string($data[self::HASH_KEY] ?? null)
        ) {
            return null;
        }
        $hash = $data[self::HASH_KEY];
        if (!$this->hash->isValid($hash)) {
            return null;
        }
        unset($data[self::VERSION_KEY], $data[self::HASH_KEY]);

        return $this->fields->read($data, $hash);
    }
}
