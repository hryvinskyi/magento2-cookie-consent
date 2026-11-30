<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Api\RuleSetFactoryInterface;
use Hryvinskyi\CookieConsent\Api\RuleSetInterface;
use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Hryvinskyi\CookieConsent\Model\Cache\MemoInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * The collector's rules of a store, cached per store under the store's tag and kept in memory for the request
 *
 * In memory first, then the module's cache, then the collector. A cached document that does not read back as
 * rules is ignored and the rules are collected again; rules that cannot be collected (the store's policy or its
 * wording cannot be read) are never cached, and the next request tries again. A warm cache answers without a
 * database query. The rule set is built from the rules through the rule set factory, once per store and request.
 */
class StoreRuleSet implements StoreRuleSetInterface, MemoInterface, ResetAfterRequestInterface
{
    public const CACHE_ID_PREFIX = 'hryvinskyi_cookie_consent_rules_';

    /**
     * @var array<int, list<BlockingRuleDataInterface>>
     */
    private array $rules = [];

    /**
     * @var array<int, RuleSetInterface>
     */
    private array $sets = [];

    /**
     * @param RuleCollector $collector
     * @param RuleSetFactoryInterface $ruleSets
     * @param ConsentCacheInterface $cache
     * @param RuleSetDocument $document
     * @param PolicyCacheTagInterface $tag
     */
    public function __construct(
        private readonly RuleCollector $collector,
        private readonly RuleSetFactoryInterface $ruleSets,
        private readonly ConsentCacheInterface $cache,
        private readonly RuleSetDocument $document,
        private readonly PolicyCacheTagInterface $tag
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): RuleSetInterface
    {
        return $this->sets[$storeId] ??= $this->ruleSets->create($this->rulesForStore($storeId));
    }

    /**
     * @inheritDoc
     */
    public function rulesForStore(int $storeId): array
    {
        return $this->rules[$storeId] ??= $this->cachedFor($storeId) ?? $this->collected($storeId);
    }

    /**
     * @inheritDoc
     */
    public function forget(): void
    {
        $this->rules = [];
        $this->sets = [];
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->forget();
    }

    /**
     * The rules the cache holds for the store; null when it holds none, or nothing that reads back as rules
     *
     * @param int $storeId
     * @return list<BlockingRuleDataInterface>|null
     */
    private function cachedFor(int $storeId): ?array
    {
        $document = $this->cache->load($this->cacheId($storeId));

        return $document === null ? null : $this->document->read($document);
    }

    /**
     * Collect the rules and keep them in the cache
     *
     * @param int $storeId
     * @return list<BlockingRuleDataInterface>
     * @throws PolicyUnavailableException
     */
    private function collected(int $storeId): array
    {
        $rules = $this->collector->collect($storeId);
        $document = $this->document->write($rules);
        if ($document !== null) {
            $this->cache->save($this->cacheId($storeId), $document, [$this->tag->forStore($storeId)]);
        }

        return $rules;
    }

    /**
     * The cache id of a store's rules
     *
     * @param int $storeId
     * @return string
     */
    private function cacheId(int $storeId): string
    {
        return self::CACHE_ID_PREFIX . $storeId;
    }
}
