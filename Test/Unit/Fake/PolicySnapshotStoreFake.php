<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicySnapshotInterface;
use Hryvinskyi\CookieConsent\Api\Exception\SnapshotUnavailableException;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;

/**
 * Answers `ensure()` with a fixed hash per store, or fails for the stores told to; records every store ensured
 */
class PolicySnapshotStoreFake implements PolicySnapshotStoreInterface
{
    /**
     * @var list<int>
     */
    public array $ensured = [];

    /**
     * @param array<int, string> $hashes the hash each store's content has now
     * @param list<int> $failing stores whose snapshot cannot be built
     */
    public function __construct(
        public array $hashes = [],
        public array $failing = []
    ) {
    }

    public function ensure(int $storeId): string
    {
        $this->ensured[] = $storeId;
        if (in_array($storeId, $this->failing, true)) {
            throw new SnapshotUnavailableException($storeId, 'told to fail');
        }

        return $this->hashes[$storeId] ?? str_repeat('0', 64);
    }

    public function policyFor(int $storeId, string $hash): ?PolicyInterface
    {
        return null;
    }

    public function find(int $storeId, string $hash): ?PolicySnapshotInterface
    {
        return null;
    }
}
