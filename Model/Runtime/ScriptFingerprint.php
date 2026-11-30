<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

/**
 * The first 16 hexadecimal digits of the script's SHA-256
 */
class ScriptFingerprint implements ScriptFingerprintInterface
{
    private const LENGTH = 16;

    /**
     * @inheritDoc
     */
    public function of(string $script): string
    {
        return substr(hash('sha256', $script), 0, self::LENGTH);
    }

    /**
     * @inheritDoc
     */
    public function matches(string $script, string $fingerprint): bool
    {
        return hash_equals($this->of($script), $fingerprint);
    }
}
