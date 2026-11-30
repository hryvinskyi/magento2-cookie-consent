<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake;

use Hryvinskyi\CookieConsent\Model\Store\StoreWebsitesInterface;

/**
 * The websites and store views the test sets
 */
class StoreWebsitesFake implements StoreWebsitesInterface
{
    /**
     * @param array<int, list<int>> $byWebsite website id → its store view ids
     */
    public function __construct(private readonly array $byWebsite = [1 => [1, 2], 2 => [3]])
    {
    }

    public function storesByWebsite(): array
    {
        return $this->byWebsite;
    }

    public function websiteOf(int $storeId): int
    {
        foreach ($this->byWebsite as $websiteId => $storeIds) {
            if (in_array($storeId, $storeIds, true)) {
                return $websiteId;
            }
        }

        throw new \InvalidArgumentException('No storefront store view has the id ' . $storeId . '.');
    }
}
