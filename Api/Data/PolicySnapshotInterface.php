<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * A stored snapshot: the content one store asked its visitors to agree to, under the hash a record names
 *
 * The document is canonical JSON, `{"sections":{"<code>":…},"v":1}`, and the hash is the lower-case SHA-256 of
 * exactly those bytes. A snapshot is never changed once stored.
 *
 * @api
 */
interface PolicySnapshotInterface
{
    /**
     * The store the content was resolved for; the store may have been deleted since
     *
     * @return int
     */
    public function getStoreId(): int;

    /**
     * The lower-case SHA-256 of the document, 64 hexadecimal characters
     *
     * @return string
     */
    public function getHash(): string;

    /**
     * The policy revision the content carries
     *
     * @return int
     */
    public function getRevision(): int;

    /**
     * The canonical bytes
     *
     * @return string
     */
    public function getDocument(): string;

    /**
     * When the snapshot was first stored, in unix seconds
     *
     * @return int
     */
    public function getCreatedAt(): int;
}
