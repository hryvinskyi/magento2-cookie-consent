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
 * A stored snapshot, as read from its row; it never changes
 */
class PolicySnapshot implements PolicySnapshotInterface
{
    /**
     * @param int $storeId
     * @param string $hash
     * @param int $revision
     * @param string $document
     * @param int $createdAt unix seconds
     */
    public function __construct(
        private readonly int $storeId,
        private readonly string $hash,
        private readonly int $revision,
        private readonly string $document,
        private readonly int $createdAt
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getHash(): string
    {
        return $this->hash;
    }

    /**
     * @inheritDoc
     */
    public function getRevision(): int
    {
        return $this->revision;
    }

    /**
     * @inheritDoc
     */
    public function getDocument(): string
    {
        return $this->document;
    }

    /**
     * @inheritDoc
     */
    public function getCreatedAt(): int
    {
        return $this->createdAt;
    }
}
