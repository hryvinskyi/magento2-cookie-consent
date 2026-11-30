<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationDataInterface;
use Hryvinskyi\CookieConsent\Api\DeclarationInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Hryvinskyi\CookieConsent\Model\Cache\MemoInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * The builder's declaration, cached per store under the store's tag and kept in memory for the request
 *
 * In memory first, then the module's cache, then the builder. A cached document that does not read back as a
 * declaration is ignored and the declaration is built again; a declaration that cannot be built is never cached,
 * and the next request tries again. A warm cache answers without a database query.
 */
class StoreDeclaration implements DeclarationInterface, MemoInterface, ResetAfterRequestInterface
{
    public const CACHE_ID_PREFIX = 'hryvinskyi_cookie_consent_declaration_';

    /**
     * @var array<int, DeclarationDataInterface>
     */
    private array $declarations = [];

    /**
     * @param DeclarationBuilderInterface $builder
     * @param ConsentCacheInterface $cache
     * @param DeclarationDocument $document
     * @param PolicyCacheTagInterface $tag
     */
    public function __construct(
        private readonly DeclarationBuilderInterface $builder,
        private readonly ConsentCacheInterface $cache,
        private readonly DeclarationDocument $document,
        private readonly PolicyCacheTagInterface $tag
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): DeclarationDataInterface
    {
        return $this->declarations[$storeId] ??= $this->cached($storeId) ?? $this->built($storeId);
    }

    /**
     * @inheritDoc
     */
    public function forget(): void
    {
        $this->declarations = [];
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->forget();
    }

    /**
     * The cached declaration of a store; null when none is cached or the entry does not read back as one
     *
     * @param int $storeId
     * @return DeclarationDataInterface|null
     */
    private function cached(int $storeId): ?DeclarationDataInterface
    {
        $document = $this->cache->load($this->cacheId($storeId));

        return $document === null ? null : $this->document->read($document);
    }

    /**
     * Build the declaration and keep it in the cache
     *
     * @param int $storeId
     * @return DeclarationDataInterface
     * @throws PolicyUnavailableException
     */
    private function built(int $storeId): DeclarationDataInterface
    {
        $declaration = $this->builder->build($storeId);
        $document = $this->document->write($declaration);
        if ($document !== null) {
            $this->cache->save($this->cacheId($storeId), $document, [$this->tag->forStore($storeId)]);
        }

        return $declaration;
    }

    /**
     * The cache id of a store's declaration
     *
     * @param int $storeId
     * @return string
     */
    private function cacheId(int $storeId): string
    {
        return self::CACHE_ID_PREFIX . $storeId;
    }
}
