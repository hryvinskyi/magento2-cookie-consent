<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;

/**
 * A cache in memory that keeps each entry's tags and counts what was asked of it
 */
class ConsentCacheFake implements ConsentCacheInterface
{
    /**
     * @var array<string, array{data: string, tags: list<string>}>
     */
    public array $entries = [];

    /**
     * @var int
     */
    public int $loads = 0;

    /**
     * @var int
     */
    public int $saves = 0;

    /**
     * @var list<list<string>>
     */
    public array $cleaned = [];

    public function load(string $id): ?string
    {
        ++$this->loads;

        return $this->entries[$id]['data'] ?? null;
    }

    public function save(string $id, string $data, array $tags): void
    {
        ++$this->saves;
        $this->entries[$id] = ['data' => $data, 'tags' => $tags];
    }

    public function cleanTags(array $tags): void
    {
        $this->cleaned[] = $tags;
        foreach ($this->entries as $id => $entry) {
            if (array_intersect($entry['tags'], $tags) !== []) {
                unset($this->entries[$id]);
            }
        }
    }
}
