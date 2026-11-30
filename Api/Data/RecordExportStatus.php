<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * Where an export of consent records stands
 *
 * Queued and running are the active states: the file is still being built, the person who asked may cancel it, and
 * they cannot start another one meanwhile. Ready, cancelled and failed are final.
 *
 * @api
 */
enum RecordExportStatus: string
{
    /** Waiting for the background run, or paused by it until its next turn */
    case Queued = 'queued';

    /** A background run is writing the file */
    case Running = 'running';

    /** The file is complete and may be fetched until it expires */
    case Ready = 'ready';

    /** Stopped by the person who asked for it; the partial file is gone */
    case Cancelled = 'cancelled';

    /** Stopped by a failure; the partial file is gone */
    case Failed = 'failed';

    /**
     * Whether the file is still being built: the export may be cancelled and blocks a second one by the same person
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return match ($this) {
            self::Queued, self::Running => true,
            self::Ready, self::Cancelled, self::Failed => false,
        };
    }
}
