<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot;

/**
 * Creates the content of a snapshot document
 */
interface SnapshotContentFactoryInterface
{
    /**
     * The canonical bytes with their hash
     *
     * @param string $document
     * @param string $hash
     * @return SnapshotContent
     */
    public function create(string $document, string $hash): SnapshotContent;
}
