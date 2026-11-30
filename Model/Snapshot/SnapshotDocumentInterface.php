<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\SnapshotUnavailableException;

/**
 * Builds a store's snapshot document from the sections' uncached sources, and stores nothing
 */
interface SnapshotDocumentInterface
{
    /**
     * The canonical bytes of what the store asks now, with their hash
     *
     * @param int $storeId
     * @return SnapshotContent
     * @throws SnapshotUnavailableException a section failed or its content has no canonical form
     */
    public function forStore(int $storeId): SnapshotContent;

    /**
     * The document of a store whose policy the caller has just built from the uncached sources
     *
     * The policy's section is that policy's content instead of a second build of it; every other section is built
     * as `forStore()` builds it, so the same content gives the same bytes either way.
     *
     * @param int $storeId
     * @param PolicyInterface $policy the store's policy as its sources say it now; its hash is ignored
     * @return SnapshotContent
     * @throws SnapshotUnavailableException another section failed or the content has no canonical form
     */
    public function withPolicy(int $storeId, PolicyInterface $policy): SnapshotContent;
}
