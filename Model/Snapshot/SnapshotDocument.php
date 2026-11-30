<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\SnapshotUnavailableException;
use Hryvinskyi\CookieConsent\Model\Policy\PolicyFields;
use Hryvinskyi\CookieConsent\Model\Snapshot\Section\PolicySection;

/**
 * The snapshot document: `{"sections":{"<code>":…,…},"v":1}` in canonical JSON, and its hash
 *
 * Every section of the pool is built for the store; the canonical form sorts them by code whatever order the pool
 * declares. A section that throws, content that has no canonical form, and a pool without any section each make
 * the whole document unavailable, the cause attached: a partial document would be a false proof. A policy handed
 * in fills the policy's section, written by the same PolicyFields the policy's section writes with, and only when
 * the pool declares that section.
 */
class SnapshotDocument implements SnapshotDocumentInterface
{
    public const VERSION = 1;
    public const SECTIONS_KEY = 'sections';
    public const VERSION_KEY = 'v';

    /**
     * @param SectionPoolInterface $sections
     * @param CanonicalJson $json
     * @param SnapshotHash $hash
     * @param SnapshotContentFactoryInterface $contents
     * @param PolicyFields $fields
     */
    public function __construct(
        private readonly SectionPoolInterface $sections,
        private readonly CanonicalJson $json,
        private readonly SnapshotHash $hash,
        private readonly SnapshotContentFactoryInterface $contents,
        private readonly PolicyFields $fields
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): SnapshotContent
    {
        return $this->document($storeId, []);
    }

    /**
     * @inheritDoc
     */
    public function withPolicy(int $storeId, PolicyInterface $policy): SnapshotContent
    {
        return $this->document($storeId, [PolicySection::CODE => $this->fields->write($policy)]);
    }

    /**
     * Build the document, taking a section's content from those given instead of building it
     *
     * @param int $storeId
     * @param array<string,array<string,mixed>> $given content by section code
     * @return SnapshotContent
     * @throws SnapshotUnavailableException
     */
    private function document(int $storeId, array $given): SnapshotContent
    {
        $built = [];
        foreach ($this->sections->sections() as $code => $section) {
            try {
                $built[$code] = $given[$code] ?? $section->build($storeId);
            } catch (\Throwable $e) {
                throw new SnapshotUnavailableException($storeId, 'the section "' . $code . '" failed', $e);
            }
        }
        if ($built === []) {
            throw new SnapshotUnavailableException($storeId, 'no snapshot section is declared');
        }

        try {
            $document = $this->json->encode([self::SECTIONS_KEY => $built, self::VERSION_KEY => self::VERSION]);
        } catch (NonCanonicalValueException $e) {
            throw new SnapshotUnavailableException($storeId, 'the content has no canonical form', $e);
        }

        return $this->contents->create($document, $this->hash->of($document));
    }
}
