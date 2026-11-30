<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

/**
 * Writes the files of waiting record exports for a bounded time
 */
interface ExportWorkerInterface
{
    /**
     * Take waiting exports one after another and write them until the run's time is up
     *
     * @return void
     */
    public function run(): void;
}
