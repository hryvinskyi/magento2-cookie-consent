<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\PolicySnapshotInterface;
use Hryvinskyi\CookieConsent\Model\Snapshot\PolicySnapshot;
use Hryvinskyi\CookieConsent\Model\Snapshot\PolicySnapshotFactoryInterface;

/**
 * Builds the real stored snapshot, as the container's factory would
 */
class PolicySnapshotFactoryFake implements PolicySnapshotFactoryInterface
{
    public function create(
        int $storeId,
        string $hash,
        int $revision,
        string $document,
        int $createdAt
    ): PolicySnapshotInterface {
        return new PolicySnapshot($storeId, $hash, $revision, $document, $createdAt);
    }
}
