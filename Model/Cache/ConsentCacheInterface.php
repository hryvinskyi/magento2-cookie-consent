<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cache;

/**
 * The module's own cache: text entries under an id, cleaned by tag
 *
 * Switched off from Cache Management, it keeps nothing: every load misses, and readers build their answer again.
 */
interface ConsentCacheInterface
{
    /**
     * The entry under the id; null when there is none
     *
     * @param string $id
     * @return string|null
     */
    public function load(string $id): ?string;

    /**
     * Keep an entry under the id, tagged
     *
     * @param string $id
     * @param string $data
     * @param list<string> $tags
     * @return void
     */
    public function save(string $id, string $data, array $tags): void;

    /**
     * Remove every entry that carries any of the tags
     *
     * @param list<string> $tags
     * @return void
     */
    public function cleanTags(array $tags): void;
}
