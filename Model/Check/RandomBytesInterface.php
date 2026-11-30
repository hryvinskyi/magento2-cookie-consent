<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * Cryptographically secure random bytes
 */
interface RandomBytesInterface
{
    /**
     * As many random bytes as asked for
     *
     * @param int $length at least 1
     * @return string
     */
    public function bytes(int $length): string;
}
