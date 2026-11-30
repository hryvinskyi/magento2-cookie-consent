<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

/**
 * Reads the blocking switch and the never-block pages of a store from the configuration
 *
 * A stored list is checked by the same rules the settings form applies. A line they refuse is dropped, and the store
 * is logged once per instance, with how many lines were dropped and never with their text. Paths past the allowed
 * number are dropped the same way.
 */
class GateSettings implements GateSettingsInterface
{
    public const XML_PATH_ENABLED = 'hryvinskyi_cookie_consent/gate/enabled';
    public const XML_PATH_SKIP_PATHS = 'hryvinskyi_cookie_consent/gate/skip_paths';

    /**
     * Stores whose dropped lines were logged already
     *
     * @var array<int, true>
     */
    private array $logged = [];

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param SkipPathRules $rules
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly SkipPathRules $rules,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function holdsBack(int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function skipPaths(int $storeId): array
    {
        $lines = $this->rules->lines(
            $this->scopeConfig->getValue(self::XML_PATH_SKIP_PATHS, ScopeInterface::SCOPE_STORE, $storeId)
        );

        $paths = [];
        $dropped = 0;
        foreach ($lines as $line) {
            if ($this->rules->problem($line) !== null
                || (!isset($paths[$line]) && count($paths) >= SkipPathRules::MAX_PATHS)
            ) {
                ++$dropped;
                continue;
            }
            $paths[$line] = true;
        }
        if ($dropped > 0) {
            $this->logOnce($storeId, $dropped);
        }

        return array_keys($paths);
    }

    /**
     * Note, once for the store, that its stored list held lines that are not used
     *
     * @param int $storeId
     * @param int $dropped
     * @return void
     */
    private function logOnce(int $storeId, int $dropped): void
    {
        if (isset($this->logged[$storeId])) {
            return;
        }
        $this->logged[$storeId] = true;
        $this->logger->warning(
            'Lines of the stored pages where nothing is held back were ignored: they are not page paths, or the list '
            . 'is longer than allowed.',
            ['store_id' => $storeId, 'ignored_lines' => $dropped]
        );
    }
}
