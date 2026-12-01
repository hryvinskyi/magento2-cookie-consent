<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

/**
 * The write that renames a provider in the stored trackers and the catalogue's suggestions
 */
interface StoreProviderBackfillRowsInterface
{
    /**
     * Give every tracker and every catalogue suggestion named by one of the names, without a privacy page, the provider
     *
     * @param list<string> $names compared exactly
     * @param string $provider
     * @return int how many trackers changed provider
     */
    public function rename(array $names, string $provider): int;
}
