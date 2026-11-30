<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake;

use Hryvinskyi\CookieConsent\Model\Export\ExportCleanerInterface;
use Hryvinskyi\CookieConsent\Model\Export\ExportWorkerInterface;

/**
 * Counts the runs and cleanings it is asked for
 */
class RecordingWorker implements ExportWorkerInterface, ExportCleanerInterface
{
    /**
     * @var int
     */
    public int $runs = 0;

    /**
     * @var int
     */
    public int $cleanings = 0;

    public function run(): void
    {
        ++$this->runs;
    }

    public function clean(): void
    {
        ++$this->cleanings;
    }
}
