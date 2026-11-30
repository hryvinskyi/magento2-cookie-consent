<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\ObservationFlagsInterface;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettingsInterface;
use Psr\Clock\ClockInterface;

/**
 * Deletes, in bounded batches, what the inbox no longer needs
 *
 * - a waiting observation not seen for the kept number of days goes: what is not seen any more needs no decision;
 * - a declared observation whose tracker is gone or has been reviewed by a person goes once it was decided longer
 *   ago than the kept number of days: until then the inbox lists it, with who added it;
 * - a declared observation whose tracker still waits for a person's review stays: undoing that tracker returns
 *   the observation to the inbox, so there must be one to return to;
 * - an ignored observation stays: the ignored ones are the list of names nobody needs to be asked about again;
 * - a day count of an observed name goes once its day lies more than {@see ObservationFlagsInterface::MAX_DAYS} days
 *   before today: no reader looks further back;
 * - a page count goes once the name was not reported from that page for the kept number of days.
 *
 * The counts of a deleted observation go with it. A day is a UTC day: a name last seen on the day that lies the kept
 * number of days before today is kept. Each kind of deletion runs at most a set number of batches a run, so a run
 * stays short whatever the tables hold; what is left goes on the next run. After deleting an observation it forgets
 * the known names.
 */
class Pruner implements PrunerInterface
{
    public const BATCH_SIZE = 500;
    public const MAX_BATCHES = 100;

    private const SECONDS_PER_DAY = 86400;
    private const DAY_FORMAT = 'Y-m-d';
    private const TIME_FORMAT = 'Y-m-d H:i:s';

    /**
     * @param PruneRowsInterface $rows
     * @param ObservationSettingsInterface $settings
     * @param ClockInterface $clock
     * @param KnownNamesInterface $knownNames
     * @param SightingPruneRowsInterface $sightings
     */
    public function __construct(
        private readonly PruneRowsInterface $rows,
        private readonly ObservationSettingsInterface $settings,
        private readonly ClockInterface $clock,
        private readonly KnownNamesInterface $knownNames,
        private readonly SightingPruneRowsInterface $sightings
    ) {
    }

    /**
     * @inheritDoc
     */
    public function prune(): int
    {
        $now = $this->clock->now()->getTimestamp();
        $kept = $now - $this->settings->getKeepDays() * self::SECONDS_PER_DAY;
        $before = gmdate(self::DAY_FORMAT, $kept);
        $decidedBefore = gmdate(self::TIME_FORMAT, $kept);
        $countedBefore = gmdate(self::DAY_FORMAT, $now - ObservationFlagsInterface::MAX_DAYS * self::SECONDS_PER_DAY);

        $deleted = $this->inBatches(
            fn (): int => $this->rows->deleteWaitingSeenBefore($before, self::BATCH_SIZE)
        ) + $this->inBatches(
            fn (): int => $this->rows->deleteServedDeclared($decidedBefore, self::BATCH_SIZE)
        );

        if ($deleted > 0) {
            $this->knownNames->forget();
        }

        $this->inBatches(fn (): int => $this->sightings->deleteDaysBefore($countedBefore, self::BATCH_SIZE));
        $this->inBatches(fn (): int => $this->sightings->deletePagesSeenBefore($before, self::BATCH_SIZE));

        return $deleted;
    }

    /**
     * Run a batch until one deletes less than a full batch, or the batch limit is reached
     *
     * @param callable():int $batch
     * @return int how many were deleted
     */
    private function inBatches(callable $batch): int
    {
        $deleted = 0;
        for ($run = 0; $run < self::MAX_BATCHES; $run++) {
            $count = $batch();
            $deleted += $count;
            if ($count < self::BATCH_SIZE) {
                break;
            }
        }

        return $deleted;
    }
}
