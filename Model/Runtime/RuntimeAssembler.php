<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\PolicyCacheTagInterface;
use Hryvinskyi\CookieConsent\Api\RuntimeScriptInterface;
use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;
use Magento\Framework\Code\Minifier\AdapterInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;
use Psr\Log\LoggerInterface;

/**
 * Joins the store's active parts and the composition root into one closure, minifies it, and caches the result
 *
 * The closure is `(function () {\n    var parts = {};\n`, the part files in pool order joined by a line break, a
 * line break and the composition root, then `\n})();\n`: the composition root is appended here and is no pool
 * item, so no declared part can sort after it.
 *
 * The script is unavailable — an empty string, one critical log line naming the cause — when a required part is
 * not active, when a part file or the composition root reads as empty, or when the result could end the inline
 * element it is printed into. It is minified always, through the platform's script minifier, which strips
 * comments and whitespace and renames nothing; a minifier that fails leaves the script unminified and is logged.
 *
 * The result is cached per store, design and static-content version under the store's policy tag, and kept for
 * the rest of the request; in developer mode, where a part file changes with no version changing, it is not
 * cached. An unavailable script is never cached, so the next request tries again.
 */
class RuntimeAssembler implements RuntimeScriptInterface, ResetAfterRequestInterface
{
    /** The composition root: the last file of the closure and the only one that runs when it is parsed */
    public const MAIN_FILE_ID = 'Hryvinskyi_CookieConsent::js/runtime/main.js';

    public const CACHE_ID_PREFIX = 'hryvinskyi_cookie_consent_runtime_';

    private const OPENING = "(function () {\n    var parts = {};\n";
    private const CLOSING = "\n})();\n";

    /** Text that would end, or change the parsing of, the inline element the script is printed into */
    private const UNPRINTABLE = ['</script', '<!--'];

    /**
     * @var array<int, string>
     */
    private array $scripts = [];

    /**
     * @param ActivePartsInterface $activeParts
     * @param PartSourceInterface $source
     * @param AdapterInterface $minifier
     * @param ConsentCacheInterface $cache
     * @param PolicyCacheTagInterface $tag
     * @param ViewContextInterface $view
     * @param LoggerInterface $logger
     * @param array<array-key,string> $requiredCodes the parts without which the composition root does not start
     */
    public function __construct(
        private readonly ActivePartsInterface $activeParts,
        private readonly PartSourceInterface $source,
        private readonly AdapterInterface $minifier,
        private readonly ConsentCacheInterface $cache,
        private readonly PolicyCacheTagInterface $tag,
        private readonly ViewContextInterface $view,
        private readonly LoggerInterface $logger,
        private readonly array $requiredCodes = []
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
        $missing = array_values(array_diff($this->requiredCodes, array_keys($active)));
        if ($missing !== []) {
            $this->logger->critical(
                'The consent runtime is unavailable: the required parts ' . implode(', ', $missing) .
                ' are not active.',
                ['store' => $storeId]
            );

            return '';
        }

        $fileIds = array_values(array_map(static fn (array $entry): string => $entry['part']->getFileId(), $active));
        $fileIds[] = self::MAIN_FILE_ID;
        $sources = [];
        foreach ($fileIds as $fileId) {
            $source = $this->source->read($fileId);
            if (trim($source) === '') {
                $this->logger->critical(
                    'The consent runtime is unavailable: the file "' . $fileId . '" is missing or empty.',
                    ['store' => $storeId]
                );

                return '';
            }
            $sources[] = $source;
        }

        $script = $this->minified(self::OPENING . implode("\n", $sources) . self::CLOSING, $storeId);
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
     * The script minified; the script itself when the minifier fails
     *
     * @param string $script
     * @param int $storeId
     * @return string
     */
    private function minified(string $script, int $storeId): string
    {
        try {
            $minified = (string) $this->minifier->minify($script);
        } catch (\Throwable $e) {
            $this->logger->error(
                'The consent runtime could not be minified and is printed as it is.',
                ['store' => $storeId, 'exception' => $e]
            );

            return $script;
        }
        if (trim($minified) === '') {
            $this->logger->error(
                'The consent runtime minifier returned nothing; the runtime is printed as it is.',
                ['store' => $storeId]
            );

            return $script;
        }

        return $minified;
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
