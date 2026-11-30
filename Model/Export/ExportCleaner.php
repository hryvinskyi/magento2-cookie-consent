<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

use Psr\Clock\ClockInterface;

/**
 * Deletes what an export leaves behind once nobody may fetch it
 *
 * A ready export's file and row go when the file expires. A final row — cancelled, failed — goes a week after its
 * last change, with any file it still names. A file no row names goes once it has not been written for an hour:
 * a run creates its file a moment before the row names it, and a run that lost its export may leave one behind.
 *
 * @phpstan-import-type ExportRow from ExportJobRowsInterface
 */
class ExportCleaner implements ExportCleanerInterface
{
    public const KEEP_FINISHED = 7 * 86400;
    public const ORPHAN_AGE = 3600;

    /**
     * @param ExportJobRowsInterface $rows
     * @param ExportFilesInterface $files
     * @param ClockInterface $clock
     */
    public function __construct(
        private readonly ExportJobRowsInterface $rows,
        private readonly ExportFilesInterface $files,
        private readonly ClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function clean(): void
    {
        $now = $this->clock->now()->getTimestamp();
        $ids = [];
        foreach ([...$this->rows->expired($now), ...$this->rows->finishedBefore($now - self::KEEP_FINISHED)] as $row) {
            if ($row['file'] !== null) {
                $this->files->delete($row['file']);
            }
            $ids[] = $row['export_id'];
        }
        if ($ids !== []) {
            $this->rows->deleteIds(array_values(array_unique($ids)));
        }

        $named = array_flip($this->rows->files());
        foreach ($this->files->names() as $name) {
            if (!isset($named[$name]) && $this->files->modifiedAt($name) < $now - self::ORPHAN_AGE) {
                $this->files->delete($name);
            }
        }
    }
}
