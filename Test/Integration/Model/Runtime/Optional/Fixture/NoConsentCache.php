<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Runtime\Optional\Fixture;

use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;

/**
 * A cache that keeps nothing: what a reader built for one test answers is never stored where the store's real
 * readers would find it, nor read from where they put theirs
 */
class NoConsentCache implements ConsentCacheInterface
{
    public function load(string $id): ?string
    {
        return null;
    }

    public function save(string $id, string $data, array $tags): void
    {
    }

    public function cleanTags(array $tags): void
    {
    }
}
