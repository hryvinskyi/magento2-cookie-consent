<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

/**
 * Draws random bytes from the operating system's secure source
 */
class RandomBytes implements RandomBytesInterface
{
    /**
     * @inheritDoc
     */
    public function bytes(int $length): string
    {
        return random_bytes(max(1, $length));
    }
}
