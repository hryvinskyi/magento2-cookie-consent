<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot\Factory;

use Hryvinskyi\CookieConsent\Api\Data\PolicySnapshotInterface;
use Hryvinskyi\CookieConsent\Api\Data\PolicySnapshotInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Snapshot\PolicySnapshotFactoryInterface;

/**
 * Delegates to the generated factory of the stored snapshot contract
 */
class PolicySnapshotFactoryAdapter implements PolicySnapshotFactoryInterface
{
    /**
     * @param PolicySnapshotInterfaceFactory $generated
     */
    public function __construct(private readonly PolicySnapshotInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        int $storeId,
        string $hash,
        int $revision,
        string $document,
        int $createdAt
    ): PolicySnapshotInterface {
        return $this->generated->create([
            'storeId' => $storeId,
            'hash' => $hash,
            'revision' => $revision,
            'document' => $document,
            'createdAt' => $createdAt,
        ]);
    }
}
