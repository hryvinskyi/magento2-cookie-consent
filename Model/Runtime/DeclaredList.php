<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Hryvinskyi\CookieConsent\Model\Cache\MemoInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\Optional\DeclaredListDocument;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredTrackersInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;
use Psr\Log\LoggerInterface;

/**
 * The declared list of a store, cached per store under the store's tag and kept in memory for the request
 *
 * In memory first, then the module's cache, then one query for every stored tracker. A cached document that does
 * not read back as a list is ignored and the list is built again; a warm cache answers without a database query.
 * Every committed tracker save or delete announces a policy change for every store, whose flush asks this memo to
 * forget and cleans the stores' tags, so the next read builds the list again.
 *
 * The list is printed into every storefront page, so a store whose list passes 500 entries is logged once each
 * time the list is built: the merchant should hear that every page carries them.
 */
class DeclaredList implements DeclaredListInterface, MemoInterface, ResetAfterRequestInterface
{
    public const CACHE_ID_PREFIX = 'hryvinskyi_cookie_consent_declared_list_';

    /** Above this many entries, building the list logs a warning */
    public const WARNING_SIZE = 500;

    /**
     * @var array<int, list<array{string, string, string}>>
     */
    private array $lists = [];

    /**
     * @param DeclaredTrackersInterface $declared
     * @param DeclaredListDocument $document
     * @param ConsentCacheInterface $cache
     * @param PolicyCacheTagInterface $tag
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly DeclaredTrackersInterface $declared,
        private readonly DeclaredListDocument $document,
        private readonly ConsentCacheInterface $cache,
        private readonly PolicyCacheTagInterface $tag,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): array
    {
        return $this->lists[$storeId] ??= $this->cachedFor($storeId) ?? $this->built($storeId);
    }

    /**
     * @inheritDoc
     */
    public function forget(): void
    {
        $this->lists = [];
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->forget();
    }

    /**
     * The list the cache holds for the store; null when it holds none, or nothing that reads back as a list
     *
     * @param int $storeId
     * @return list<array{string, string, string}>|null
     */
    private function cachedFor(int $storeId): ?array
    {
        $document = $this->cache->load($this->cacheId($storeId));

        return $document === null ? null : $this->document->read($document);
    }

    /**
     * Build the list from the stored trackers and keep it in the cache
     *
     * @param int $storeId
     * @return list<array{string, string, string}>
     */
    private function built(int $storeId): array
    {
        $entries = [];
        foreach ($this->declared->all() as $tracker) {
            $entry = $this->document->entry($tracker);
            if ($entry !== null) {
                $entries[] = $entry;
            }
        }
        if (count($entries) > self::WARNING_SIZE) {
            $this->logger->warning(
                'The declared trackers of store ' . $storeId . ' list ' . count($entries) . ' cookies and storage ' .
                'keys, more than ' . self::WARNING_SIZE . '; every storefront page carries all of them.',
                ['store' => $storeId]
            );
        }
        $document = $this->document->write($entries);
        if ($document !== null) {
            $this->cache->save($this->cacheId($storeId), $document, [$this->tag->forStore($storeId)]);
        }

        return $entries;
    }

    /**
     * The cache id of a store's list
     *
     * @param int $storeId
     * @return string
     */
    private function cacheId(int $storeId): string
    {
        return self::CACHE_ID_PREFIX . $storeId;
    }
}
