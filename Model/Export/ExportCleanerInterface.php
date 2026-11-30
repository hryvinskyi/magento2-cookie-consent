<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

/**
 * Deletes the record export files and rows nobody may fetch any more
 */
interface ExportCleanerInterface
{
    /**
     * Delete expired files with their rows, final rows past their keeping time, and files no row names
     *
     * @return void
     */
    public function clean(): void;
}
