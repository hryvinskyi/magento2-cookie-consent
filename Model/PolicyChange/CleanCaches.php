<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\PolicyChange;

use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Hryvinskyi\CookieConsent\Model\Cache\MemoInterface;
use Magento\Framework\Event\ManagerInterface as EventManagerInterface;
use Magento\Framework\Indexer\CacheContextFactory;

/**
 * Drops what the stores' policies were cached as, in memory, in the module's cache and in the page cache
 *
 * In this order: every memoising reader forgets, the module's cache type is cleaned by the stores' tags, and the
 * platform's clean-by-tags event is dispatched with a cache context that carries the same tags. The built-in page
 * cache and a caching proxy in front of the store both clean by that event, so every cached page that printed a
 * store's policy goes with it.
 */
class CleanCaches implements StepInterface
{
    private const CLEAN_BY_TAGS_EVENT = 'clean_cache_by_tags';

    /**
     * @param ConsentCacheInterface $cache
     * @param PolicyCacheTagInterface $tag
     * @param EventManagerInterface $events
     * @param CacheContextFactory $cacheContextFactory
     * @param array<array-key,MemoInterface> $memos
     */
    public function __construct(
        private readonly ConsentCacheInterface $cache,
        private readonly PolicyCacheTagInterface $tag,
        private readonly EventManagerInterface $events,
        private readonly CacheContextFactory $cacheContextFactory,
        private readonly array $memos = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function apply(array $storeIds): void
    {
        foreach ($this->memos as $memo) {
            $memo->forget();
        }

        $tags = array_map(fn (int $storeId): string => $this->tag->forStore($storeId), $storeIds);
        $this->cache->cleanTags($tags);

        $context = $this->cacheContextFactory->create();
        $context->registerTags($tags);
        $this->events->dispatch(self::CLEAN_BY_TAGS_EVENT, ['object' => $context]);
    }
}
