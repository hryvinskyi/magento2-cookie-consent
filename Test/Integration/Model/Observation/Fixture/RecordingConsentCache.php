<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture;

use Hryvinskyi\CookieConsent\Model\Cache\ConsentCacheInterface;

/**
 * The module's real cache, counting every entry it is asked to keep
 */
class RecordingConsentCache implements ConsentCacheInterface
{
    /**
     * @var int
     */
    public int $saves = 0;

    /**
     * @param ConsentCacheInterface $cache
     */
    public function __construct(private readonly ConsentCacheInterface $cache)
    {
    }

    /**
     * @inheritDoc
     */
    public function load(string $id): ?string
    {
        return $this->cache->load($id);
    }

    /**
     * @inheritDoc
     */
    public function save(string $id, string $data, array $tags): void
    {
        ++$this->saves;
        $this->cache->save($id, $data, $tags);
    }

    /**
     * @inheritDoc
     */
    public function cleanTags(array $tags): void
    {
        $this->cache->cleanTags($tags);
    }
}
