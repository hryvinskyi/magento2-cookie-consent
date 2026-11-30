<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Guard;

/**
 * The `off` mode: every cookie is written, and nothing is read, built or reported to decide it
 */
class Unguarded implements CookieModeInterface
{
    /**
     * @inheritDoc
     */
    public function allows(string $name, int $storeId): bool
    {
        return true;
    }
}
