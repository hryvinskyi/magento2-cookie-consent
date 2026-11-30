<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cache;

/**
 * A reader that keeps answers in memory for the request and can be told to forget them
 *
 * A policy change asks every memo in its pool to forget before the caches are cleaned, so the rest of the request
 * does not go on answering from what was read before the change.
 */
interface MemoInterface
{
    /**
     * Drop every answer kept in memory
     *
     * @return void
     */
    public function forget(): void;
}
