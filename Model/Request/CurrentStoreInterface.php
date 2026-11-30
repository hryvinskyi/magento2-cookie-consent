<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Request;

/**
 * The store this request runs in
 */
interface CurrentStoreInterface
{
    /**
     * The id of the current store
     *
     * @return int
     */
    public function id(): int;
}
