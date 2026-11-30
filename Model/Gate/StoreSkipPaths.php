<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Gate;

use Hryvinskyi\CookieConsent\Model\Config\GateSettingsInterface;

/**
 * Joins the never-block lines a store's settings list to the store's base path
 *
 * The settings reader has already dropped every line that is not a page path, so each joined path starts with the
 * store's base path. A store that lists no line is not resolved at all.
 */
class StoreSkipPaths implements StoreSkipPathsInterface
{
    /**
     * @param GateSettingsInterface $settings
     * @param StoreBasePathInterface $basePath
     * @param SkipPathMatcherInterface $matcher
     */
    public function __construct(
        private readonly GateSettingsInterface $settings,
        private readonly StoreBasePathInterface $basePath,
        private readonly SkipPathMatcherInterface $matcher
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): array
    {
        $lines = $this->settings->skipPaths($storeId);
        if ($lines === []) {
            return [];
        }

        return $this->matcher->join($this->basePath->forStore($storeId), $lines);
    }
}
