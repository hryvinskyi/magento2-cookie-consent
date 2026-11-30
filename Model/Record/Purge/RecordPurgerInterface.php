<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Purge;

/**
 * Deletes the consent records older than the retention, and the snapshots no remaining record needs
 */
interface RecordPurgerInterface
{
    /**
     * Run one bounded purge; what is left goes on the next run
     *
     * @return array{records: int, snapshots: int} how many of each were deleted
     */
    public function purge(): array;
}
