<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * The short-lived token a check's test window carries: 32 random bytes as base64url without padding
 *
 * Only its hash is ever stored, so a stored run cannot be driven by whoever reads the table.
 */
interface CheckTokenInterface
{
    /**
     * A new token
     *
     * @return string 43 characters of the base64url alphabet
     */
    public function issue(): string;

    /**
     * Whether the text has a token's shape
     *
     * @param string $token
     * @return bool
     */
    public function isWellFormed(string $token): bool;

    /**
     * The token's SHA-256, 32 raw bytes
     *
     * @param string $token
     * @return string
     */
    public function hash(string $token): string;
}
