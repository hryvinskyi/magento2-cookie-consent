<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicySnapshotInterface;
use Hryvinskyi\CookieConsent\Api\Exception\SnapshotUnavailableException;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Hryvinskyi\CookieConsent\Model\Policy\PolicyFields;
use Hryvinskyi\CookieConsent\Model\Snapshot\Section\PolicySection;
use Psr\Log\LoggerInterface;

/**
 * Snapshots stored by store and hash, content-addressed
 *
 * `ensure()` asks the database whether the store holds the hash before it writes, so a repeated call costs one
 * lookup and no insert. A document is stored only when it reads back as a policy: the revision column comes from
 * that policy, and a document the recorder could never re-check against is never written. A stored document is
 * parsed, never cast, and read back only when its bytes still hash to the hash it is stored under.
 */
class PolicySnapshotStore implements PolicySnapshotStoreInterface
{
    /** Deep enough for any section a module may add */
    private const DEPTH = 64;

    private const DOCUMENT_KEYS = [SnapshotDocument::SECTIONS_KEY, SnapshotDocument::VERSION_KEY];

    /**
     * @param SnapshotDocumentInterface $documents
     * @param SnapshotRowsInterface $rows
     * @param PolicySnapshotFactoryInterface $snapshots
     * @param PolicyFields $fields
     * @param SnapshotHash $hash
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly SnapshotDocumentInterface $documents,
        private readonly SnapshotRowsInterface $rows,
        private readonly PolicySnapshotFactoryInterface $snapshots,
        private readonly PolicyFields $fields,
        private readonly SnapshotHash $hash,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function ensure(int $storeId): string
    {
        $content = $this->documents->forStore($storeId);
        $hash = $content->getHash();
        if ($this->rows->has($storeId, $hash)) {
            return $hash;
        }

        $policy = $this->policyIn($content->getDocument(), $hash);
        if ($policy === null) {
            throw new SnapshotUnavailableException($storeId, 'the document does not read back as a policy');
        }
        $this->rows->add($storeId, $hash, $policy->getRevision(), $content->getDocument());

        return $hash;
    }

    /**
     * @inheritDoc
     */
    public function policyFor(int $storeId, string $hash): ?PolicyInterface
    {
        $snapshot = $this->find($storeId, $hash);
        if ($snapshot === null) {
            return null;
        }

        $policy = $this->policyIn($snapshot->getDocument(), $hash);
        if ($policy === null) {
            $this->logger->critical(
                'A stored consent policy snapshot does not read back as a policy.',
                ['store_id' => $storeId, 'hash' => $hash]
            );
        }

        return $policy;
    }

    /**
     * @inheritDoc
     */
    public function find(int $storeId, string $hash): ?PolicySnapshotInterface
    {
        if (!$this->hash->isValid($hash)) {
            return null;
        }
        $row = $this->rows->find($storeId, $hash);
        if ($row === null) {
            return null;
        }

        return $this->snapshots->create($storeId, $hash, $row['revision'], $row['document'], $row['created_at']);
    }

    /**
     * The policy a snapshot document holds, carrying the hash
     *
     * Null for bytes that do not hash to it, or that are not exactly a version-1 document with a policy section.
     *
     * @param string $document
     * @param string $hash
     * @return PolicyInterface|null
     */
    private function policyIn(string $document, string $hash): ?PolicyInterface
    {
        if ($this->hash->of($document) !== $hash) {
            return null;
        }
        try {
            $data = json_decode($document, true, self::DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($data)) {
            return null;
        }
        $keys = array_map('strval', array_keys($data));
        sort($keys);
        $sections = $data[SnapshotDocument::SECTIONS_KEY] ?? null;
        if ($keys !== self::DOCUMENT_KEYS
            || $data[SnapshotDocument::VERSION_KEY] !== SnapshotDocument::VERSION
            || !is_array($sections)
            || !array_key_exists(PolicySection::CODE, $sections)
        ) {
            return null;
        }

        return $this->fields->read($sections[PolicySection::CODE], $hash);
    }
}
