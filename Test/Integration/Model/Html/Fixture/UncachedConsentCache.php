<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Html\Fixture;

use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;

/**
 * A cache that keeps nothing, as the module's cache does when it is switched off
 *
 * A reader a test builds over other sources than the installation's must not share the store's cache entry with
 * the installation's reader: whichever reads first would answer for both.
 */
class UncachedConsentCache implements ConsentCacheInterface
{
    /**
     * @inheritDoc
     */
    public function load(string $id): ?string
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function save(string $id, string $data, array $tags): void
    {
    }

    /**
     * @inheritDoc
     */
    public function cleanTags(array $tags): void
    {
    }
}
