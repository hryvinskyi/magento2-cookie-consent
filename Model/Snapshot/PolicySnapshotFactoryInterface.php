<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot;

use Hryvinskyi\CookieConsent\Api\Data\PolicySnapshotInterface;

/**
 * Creates the stored snapshots the snapshot store hands out
 */
interface PolicySnapshotFactoryInterface
{
    /**
     * A stored snapshot
     *
     * @param int $storeId
     * @param string $hash
     * @param int $revision
     * @param string $document
     * @param int $createdAt unix seconds
     * @return PolicySnapshotInterface
     */
    public function create(
        int $storeId,
        string $hash,
        int $revision,
        string $document,
        int $createdAt
    ): PolicySnapshotInterface;
}
