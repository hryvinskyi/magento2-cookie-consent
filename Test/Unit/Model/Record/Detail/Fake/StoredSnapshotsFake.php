<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Detail\Fake;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicySnapshotInterface;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;

/**
 * Stored snapshots and the policies they hold, by hash, for any store; never stores anything
 */
class StoredSnapshotsFake implements PolicySnapshotStoreInterface
{
    /**
     * @param array<string, PolicyInterface> $policies by hash
     * @param array<string, PolicySnapshotInterface> $snapshots by hash
     */
    public function __construct(
        public array $policies = [],
        public array $snapshots = []
    ) {
    }

    public function ensure(int $storeId): string
    {
        throw new \LogicException('Describing a record never stores a snapshot.');
    }

    public function policyFor(int $storeId, string $hash): ?PolicyInterface
    {
        return $this->policies[$hash] ?? null;
    }

    public function find(int $storeId, string $hash): ?PolicySnapshotInterface
    {
        return $this->snapshots[$hash] ?? null;
    }
}
