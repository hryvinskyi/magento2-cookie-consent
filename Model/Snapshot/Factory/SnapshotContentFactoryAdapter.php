<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot\Factory;

use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotContent;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotContentFactory;
use Hryvinskyi\CookieConsent\Model\Snapshot\SnapshotContentFactoryInterface;

/**
 * Delegates to the generated factory of the snapshot content
 */
class SnapshotContentFactoryAdapter implements SnapshotContentFactoryInterface
{
    /**
     * @param SnapshotContentFactory $generated
     */
    public function __construct(private readonly SnapshotContentFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(string $document, string $hash): SnapshotContent
    {
        return $this->generated->create(['document' => $document, 'hash' => $hash]);
    }
}
