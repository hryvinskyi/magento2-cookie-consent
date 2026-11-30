<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Cron;

use Hryvinskyi\CookieConsent\Model\Export\ExportCleanerInterface;

/**
 * Deletes expired consent record export files and the rows of old exports
 */
class CleanExports
{
    /**
     * @param ExportCleanerInterface $cleaner
     */
    public function __construct(private readonly ExportCleanerInterface $cleaner)
    {
    }

    /**
     * Cron entry point
     *
     * @return void
     */
    public function execute(): void
    {
        $this->cleaner->clean();
    }
}
