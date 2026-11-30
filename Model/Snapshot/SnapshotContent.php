<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot;

/**
 * A store's snapshot document as built now, not necessarily stored: its canonical bytes and their hash
 */
class SnapshotContent
{
    /**
     * @param string $document the canonical bytes
     * @param string $hash the lower-case SHA-256 of the bytes
     */
    public function __construct(
        private readonly string $document,
        private readonly string $hash
    ) {
    }

    /**
     * The canonical bytes
     *
     * @return string
     */
    public function getDocument(): string
    {
        return $this->document;
    }

    /**
     * The lower-case SHA-256 of the bytes
     *
     * @return string
     */
    public function getHash(): string
    {
        return $this->hash;
    }
}
