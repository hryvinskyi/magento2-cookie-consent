<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Cache\Fake;

use Magento\Framework\Cache\CacheConstants;
use Magento\Framework\Cache\FrontendInterface;

/**
 * A cache frontend in memory whose tag index is kept apart from its entries, as a file backend keeps it
 *
 * `loseFromIndex` drops an entry from every tag's index while the entry stays readable: what a backend whose index
 * file is rewritten without a lock ends up with when requests write at once. A tag clean matches entries through
 * the index only, so it leaves such an entry in place.
 */
class IndexedFrontendFake implements FrontendInterface
{
    /**
     * @var array<string, string>
     */
    public array $entries = [];

    /**
     * Each tag to the ids it indexes
     *
     * @var array<string, array<string, true>>
     */
    private array $index = [];

    /**
     * Keep the entry readable, and forget it in every tag's index
     *
     * @param string $identifier
     * @return void
     */
    public function loseFromIndex(string $identifier): void
    {
        foreach ($this->index as $tag => $ids) {
            unset($ids[$identifier]);
            $this->index[$tag] = $ids;
        }
    }

    /**
     * @inheritDoc
     */
    public function test($identifier)
    {
        return isset($this->entries[$identifier]) ? 1 : false;
    }

    /**
     * @inheritDoc
     */
    public function load($identifier)
    {
        return $this->entries[$identifier] ?? false;
    }

    /**
     * @inheritDoc
     *
     * @param mixed $data
     * @param string $identifier
     * @param array<array-key, string> $tags
     * @param int|null $lifeTime
     */
    public function save($data, $identifier, array $tags = [], $lifeTime = null)
    {
        if (!is_string($data)) {
            return false;
        }
        $this->entries[$identifier] = $data;
        foreach ($tags as $tag) {
            $this->index[$tag][$identifier] = true;
        }

        return true;
    }

    /**
     * @inheritDoc
     */
    public function remove($identifier)
    {
        unset($this->entries[$identifier]);

        return true;
    }

    /**
     * Remove what the index says carries every tag (matching) or any of them (matching any); all entries otherwise
     *
     * @param string $mode
     * @param array<array-key, string> $tags
     * @return bool
     */
    public function clean($mode = CacheConstants::CLEANING_MODE_ALL, array $tags = [])
    {
        if ($mode === CacheConstants::CLEANING_MODE_ALL) {
            $this->entries = [];
            $this->index = [];

            return true;
        }
        $sets = array_map(fn (string $tag): array => array_keys($this->index[$tag] ?? []), array_values($tags));
        $ids = $mode === CacheConstants::CLEANING_MODE_MATCHING_ANY_TAG
            ? array_merge([], ...$sets)
            : ($sets === [] ? [] : array_intersect(...$sets));
        foreach ($ids as $id) {
            unset($this->entries[$id]);
        }

        return true;
    }

    /**
     * @inheritDoc
     */
    public function getBackend()
    {
        throw new \LogicException('The fake frontend has no backend.');
    }

    /**
     * @inheritDoc
     */
    public function getLowLevelFrontend()
    {
        throw new \LogicException('The fake frontend has no low-level frontend.');
    }
}
