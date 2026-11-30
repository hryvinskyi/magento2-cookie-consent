<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Cron;

use Hryvinskyi\CookieConsent\Model\Export\ExportWorkerInterface;

/**
 * Writes the files of the waiting consent record exports, for a bounded time per run
 */
class ExportRecords
{
    /**
     * @param ExportWorkerInterface $worker
     */
    public function __construct(private readonly ExportWorkerInterface $worker)
    {
    }

    /**
     * Cron entry point
     *
     * @return void
     */
    public function execute(): void
    {
        $this->worker->run();
    }
}
