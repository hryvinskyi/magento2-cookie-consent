<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check\Pages;

use Hryvinskyi\CookieConsent\Model\Check\CheckPagesInterface;

/**
 * The store's home page
 */
class HomePage implements CheckPagesInterface
{
    /**
     * @inheritDoc
     */
    public function paths(int $storeId): array
    {
        return ['/'];
    }
}
