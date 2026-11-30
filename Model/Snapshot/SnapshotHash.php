<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Snapshot;

/**
 * The policy hash: the lower-case SHA-256 of a snapshot's canonical bytes, and its spelling
 */
class SnapshotHash
{
    private const ALGORITHM = 'sha256';
    private const SPELLING = '/^[0-9a-f]{64}$/D';

    /**
     * The hash of a snapshot document
     *
     * @param string $document the canonical bytes
     * @return string 64 lower-case hexadecimal characters
     */
    public function of(string $document): string
    {
        return hash(self::ALGORITHM, $document);
    }

    /**
     * Whether a string is spelled as a hash: exactly 64 lower-case hexadecimal characters
     *
     * @param string $hash
     * @return bool
     */
    public function isValid(string $hash): bool
    {
        return preg_match(self::SPELLING, $hash) === 1;
    }
}
