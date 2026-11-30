<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\PolicyChangeInterface;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Hryvinskyi\CookieConsent\Api\SnapshotReconcilerInterface;
use Hryvinskyi\CookieConsent\Model\Store\StorefrontStoresInterface;
use Psr\Log\LoggerInterface;

/**
 * For each storefront store where the module is served — on for the store, or test mode on: store the snapshot of
 * what it asks now, and announce a change when its cached policy carries another hash; then one flush for the run
 *
 * The hash of what the store asks now is the one `ensure()` answers, so the document is built once a store. A
 * store whose cache holds no policy needs nothing beyond the snapshot: its next reader builds the policy afresh.
 * The run flushes by itself because nothing else would: a job has no request whose end does it.
 */
class Reconciler implements SnapshotReconcilerInterface
{
    /**
     * @param StorefrontStoresInterface $stores
     * @param ConsentActivityInterface $activity
     * @param PolicySnapshotStoreInterface $snapshots
     * @param CachedPolicyInterface $cachedPolicies
     * @param PolicyChangeInterface $policyChange
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly StorefrontStoresInterface $stores,
        private readonly ConsentActivityInterface $activity,
        private readonly PolicySnapshotStoreInterface $snapshots,
        private readonly CachedPolicyInterface $cachedPolicies,
        private readonly PolicyChangeInterface $policyChange,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function reconcile(): void
    {
        $announced = false;
        foreach ($this->stores->ids() as $storeId) {
            if (!$this->activity->isServed($storeId)) {
                continue;
            }
            try {
                $announced = $this->reconcileStore($storeId) || $announced;
            } catch (\Throwable $e) {
                $this->logger->error(
                    'The consent policy snapshot of a store could not be reconciled.',
                    ['exception' => $e, 'store_id' => $storeId]
                );
            }
        }

        if ($announced) {
            $this->policyChange->flush();
        }
    }

    /**
     * Store the store's snapshot; announce the store when its cached policy is stale
     *
     * @param int $storeId
     * @return bool whether the store was announced
     */
    private function reconcileStore(int $storeId): bool
    {
        $hash = $this->snapshots->ensure($storeId);
        $cached = $this->cachedPolicies->cachedFor($storeId);
        if ($cached === null || $cached->getHash() === $hash) {
            return false;
        }
        $this->policyChange->announce([$storeId]);

        return true;
    }
}
