<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicySnapshotInterface;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;

/**
 * The stored policies by store and hash; records every lookup and never stores anything
 */
class SnapshotPoliciesFake implements PolicySnapshotStoreInterface
{
    /**
     * @var list<array{store: int, hash: string}>
     */
    public array $lookups = [];

    /**
     * @param array<int, array<string, PolicyInterface>> $policies by store id, then hash
     */
    public function __construct(public array $policies = [])
    {
    }

    public function ensure(int $storeId): string
    {
        throw new \LogicException('A decision never stores a snapshot.');
    }

    public function policyFor(int $storeId, string $hash): ?PolicyInterface
    {
        $this->lookups[] = ['store' => $storeId, 'hash' => $hash];

        return $this->policies[$storeId][$hash] ?? null;
    }

    public function find(int $storeId, string $hash): ?PolicySnapshotInterface
    {
        throw new \LogicException('A decision only asks for the policy a snapshot holds.');
    }
}
