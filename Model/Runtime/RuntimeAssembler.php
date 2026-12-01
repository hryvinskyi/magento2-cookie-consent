<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Hryvinskyi\CookieConsent\Api\RuntimeScriptInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;
use Psr\Log\LoggerInterface;

/**
 * The store's script: the closure of the store's active parts, checked for what an inline script element cannot hold,
 * and cached
 *
 * The active parts are ActivePartsInterface's answer, the same one that fills the settings document's `active` list;
 * the closure is ClosureAssemblerInterface's, read through the storefront's current design.
 *
 * The script is unavailable — an empty string, one critical log line naming the cause — when a required part is
 * not active, when a part file or the composition root reads as empty, or when the result could end the inline
 * element it is printed into.
 *
 * The result is cached per store, design and static-content version under the store's policy tag, and kept for
 * the rest of the request; in developer mode, where a part file changes with no version changing, it is not
 * cached. An unavailable script is never cached, so the next request tries again.
 */
class RuntimeAssembler implements RuntimeScriptInterface, ResetAfterRequestInterface
{
    public const CACHE_ID_PREFIX = 'hryvinskyi_cookie_consent_runtime_';

    /** The design the store's script is read through: the storefront's, with its current theme and locale */
    private const DESIGN = ['area' => 'frontend'];

    /** Text that would end, or change the parsing of, the inline element the script is printed into */
    private const UNPRINTABLE = ['</script', '<!--'];

    /**
     * @var array<int, string>
     */
    private array $scripts = [];

    /**
     * @param ActivePartsInterface $activeParts
     * @param RequiredPartsInterface $requiredParts
     * @param ClosureAssemblerInterface $closureAssembler
     * @param ConsentCacheInterface $cache
     * @param PolicyCacheTagInterface $tag
     * @param ViewContextInterface $view
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ActivePartsInterface $activeParts,
        private readonly RequiredPartsInterface $requiredParts,
        private readonly ClosureAssemblerInterface $closureAssembler,
        private readonly ConsentCacheInterface $cache,
        private readonly PolicyCacheTagInterface $tag,
        private readonly ViewContextInterface $view,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): string
    {
        if (isset($this->scripts[$storeId])) {
            return $this->scripts[$storeId];
        }
        $cached = $this->view->isDeveloperMode() ? null : $this->cache->load($this->cacheId($storeId));
        if ($cached !== null && $cached !== '') {
            return $this->scripts[$storeId] = $cached;
        }
        $script = $this->assembled($storeId);
        if ($script === '') {
            return '';
        }
        if (!$this->view->isDeveloperMode()) {
            $this->cache->save($this->cacheId($storeId), $script, [$this->tag->forStore($storeId)]);
        }

        return $this->scripts[$storeId] = $script;
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->scripts = [];
    }

    /**
     * The minified script of the store's active parts; an empty string, logged, when it is unavailable
     *
     * @param int $storeId
     * @return string
     */
    private function assembled(int $storeId): string
    {
        $active = $this->activeParts->forStore($storeId);
        $missing = $this->requiredParts->missingFrom(array_keys($active));
        if ($missing !== []) {
            $this->logger->critical(
                'The consent runtime is unavailable: the required parts ' . implode(', ', $missing) .
                ' are not active.',
                ['store' => $storeId]
            );

            return '';
        }

        try {
            $script = $this->closureAssembler->assemble(
                array_map(static fn (array $entry): RuntimePartInterface => $entry['part'], $active),
                self::DESIGN,
                ['store' => $storeId]
            );
        } catch (RuntimeUnavailableException $e) {
            $this->logger->critical('The consent runtime is unavailable: ' . $e->getMessage(), ['store' => $storeId]);

            return '';
        }
        foreach (self::UNPRINTABLE as $text) {
            if (stripos($script, $text) !== false) {
                $this->logger->critical(
                    'The consent runtime is unavailable: it contains "' . $text . '", which cannot be printed ' .
                    'inside a script element.',
                    ['store' => $storeId]
                );

                return '';
            }
        }

        return $script;
    }

    /**
     * The cache id of a store's script under the current design and static-content version
     *
     * @param int $storeId
     * @return string
     */
    private function cacheId(int $storeId): string
    {
        return self::CACHE_ID_PREFIX . $storeId . '_'
            . sha1($this->view->getTheme() . '|' . $this->view->getStaticVersion());
    }
}
