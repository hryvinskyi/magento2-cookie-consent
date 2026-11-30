<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

/**
 * A short fingerprint of a runtime script: the part of the external script's address that changes with the script
 */
interface ScriptFingerprintInterface
{
    /**
     * The fingerprint of the script
     *
     * @param string $script
     * @return string
     */
    public function of(string $script): string;

    /**
     * Whether a fingerprint someone sent is the script's
     *
     * @param string $script
     * @param string $fingerprint
     * @return bool
     */
    public function matches(string $script, string $fingerprint): bool;
}
