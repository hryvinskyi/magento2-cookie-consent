<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Cron;

use Hryvinskyi\CookieConsent\Model\Record\Purge\RecordPurgerInterface;

/**
 * Deletes the consent records older than the retention, and the snapshots no remaining record needs
 */
class PurgeRecords
{
    /**
     * @param RecordPurgerInterface $purger
     */
    public function __construct(private readonly RecordPurgerInterface $purger)
    {
    }

    /**
     * Cron entry point
     *
     * @return void
     */
    public function execute(): void
    {
        $this->purger->purge();
    }
}
