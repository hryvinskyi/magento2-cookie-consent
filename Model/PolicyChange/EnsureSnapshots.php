<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\PolicyChange;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\PolicySnapshotStoreInterface;
use Psr\Log\LoggerInterface;

/**
 * Stores the snapshot of what each changed store asks now, where the module is served: on for the store, or test
 * mode on
 *
 * A store where the module is not served gets none: switching the module or test mode on is itself an announced
 * change of the settings, which stores it then. A store whose snapshot cannot be stored is logged and the next one
 * still runs.
 */
class EnsureSnapshots implements StepInterface
{
    /**
     * @param ConsentActivityInterface $activity
     * @param PolicySnapshotStoreInterface $snapshots
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ConsentActivityInterface $activity,
        private readonly PolicySnapshotStoreInterface $snapshots,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function apply(array $storeIds): void
    {
        foreach ($storeIds as $storeId) {
            if (!$this->activity->isServed($storeId)) {
                continue;
            }
            try {
                $this->snapshots->ensure($storeId);
            } catch (\Throwable $e) {
                $this->logger->error(
                    'The consent policy snapshot of a changed store could not be stored.',
                    ['exception' => $e, 'store_id' => $storeId]
                );
            }
        }
    }
}
