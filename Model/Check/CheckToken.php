<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * Draws the token's bytes through the random source and hashes it with SHA-256
 */
class CheckToken implements CheckTokenInterface
{
    private const BYTES = 32;
    private const SHAPE = '/^[A-Za-z0-9_-]{43}$/';

    /**
     * @param RandomBytesInterface $random
     */
    public function __construct(private readonly RandomBytesInterface $random)
    {
    }

    /**
     * @inheritDoc
     */
    public function issue(): string
    {
        return rtrim(strtr(base64_encode($this->random->bytes(self::BYTES)), '+/', '-_'), '=');
    }

    /**
     * @inheritDoc
     */
    public function isWellFormed(string $token): bool
    {
        return preg_match(self::SHAPE, $token) === 1;
    }

    /**
     * @inheritDoc
     */
    public function hash(string $token): string
    {
        return hash('sha256', $token, true);
    }
}
