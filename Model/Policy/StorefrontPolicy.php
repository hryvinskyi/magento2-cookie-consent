<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Policy;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Api\Exception\SnapshotUnavailableException;
use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Api\PolicyFactoryInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Hryvinskyi\CookieConsent\Model\Cache\MemoInterface;
use Hryvinskyi\CookieConsent\Model\Snapshot\CachedPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotDocumentInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * The builder's policy with the hash of the store's snapshot document, cached per store under the store's tag and
 * kept in memory for the request
 *
 * In memory first, then the module's cache, then the builder. On a cold cache the snapshot document is made of the
 * policy just built and the other sections' uncached sources, and only its hash is kept: the reader stores no
 * snapshot, that is left to the step after an announced change and to the reconciling job. A cached document that
 * does not read back as a policy with a hash is ignored and the policy is built again; a policy whose content or
 * snapshot cannot be built is never cached, and the next request tries again. A warm cache answers without a
 * database query.
 */
class StorefrontPolicy implements
    StorefrontPolicyInterface,
    CachedPolicyInterface,
    MemoInterface,
    ResetAfterRequestInterface
{
    public const CACHE_ID_PREFIX = 'hryvinskyi_cookie_consent_policy_';

    /**
     * @var array<int, PolicyInterface>
     */
    private array $policies = [];

    /**
     * @param PolicyBuilderInterface $builder
     * @param SnapshotDocumentInterface $snapshots
     * @param PolicyFactoryInterface $policyFactory
     * @param ConsentCacheInterface $cache
     * @param PolicyDocument $document
     * @param PolicyCacheTagInterface $tag
     */
    public function __construct(
        private readonly PolicyBuilderInterface $builder,
        private readonly SnapshotDocumentInterface $snapshots,
        private readonly PolicyFactoryInterface $policyFactory,
        private readonly ConsentCacheInterface $cache,
        private readonly PolicyDocument $document,
        private readonly PolicyCacheTagInterface $tag
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): PolicyInterface
    {
        return $this->policies[$storeId] ??= $this->cachedFor($storeId) ?? $this->built($storeId);
    }

    /**
     * @inheritDoc
     */
    public function cachedFor(int $storeId): ?PolicyInterface
    {
        $document = $this->cache->load($this->cacheId($storeId));

        return $document === null ? null : $this->document->read($document);
    }

    /**
     * @inheritDoc
     */
    public function forget(): void
    {
        $this->policies = [];
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->forget();
    }

    /**
     * Build the policy with its hash and keep it in the cache
     *
     * @param int $storeId
     * @return PolicyInterface
     * @throws PolicyUnavailableException
     */
    private function built(int $storeId): PolicyInterface
    {
        $content = $this->builder->build($storeId);
        try {
            $policy = $this->policyFactory->create(
                $content->getModel(),
                $content->getRevision(),
                $content->getLifetime(),
                $content->getCategories(),
                $this->snapshots->withPolicy($storeId, $content)->getHash(),
                $content->getGrantedBeforeDecision()
            );
        } catch (SnapshotUnavailableException $e) {
            throw new PolicyUnavailableException(PolicyUnavailableReason::Snapshot, $storeId, $e);
        } catch (InvalidPolicyException $e) {
            throw new PolicyUnavailableException(PolicyUnavailableReason::InvalidPolicy, $storeId, $e);
        }

        $document = $this->document->write($policy);
        if ($document !== null) {
            $this->cache->save($this->cacheId($storeId), $document, [$this->tag->forStore($storeId)]);
        }

        return $policy;
    }

    /**
     * The cache id of a store's policy
     *
     * @param int $storeId
     * @return string
     */
    private function cacheId(int $storeId): string
    {
        return self::CACHE_ID_PREFIX . $storeId;
    }
}
