<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\DeclaredTrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;

/**
 * Builds the declared trackers from the tracker table's rows, through the pattern and declared-tracker factories
 *
 * Every row a save wrote satisfies the tracker rules. A row that cannot be a declared tracker — a pattern outside
 * the grammar, an unknown storage kind, a category code outside the grammar — was edited by hand, and is left out:
 * its names are then undeclared, which refuses what it would have allowed rather than allowing more.
 */
class DeclaredTrackers implements DeclaredTrackersInterface
{
    /**
     * @param DeclaredTrackerRowsInterface $rows
     * @param TrackerPatternFactoryInterface $patterns
     * @param DeclaredTrackerFactoryInterface $declaredTrackers
     */
    public function __construct(
        private readonly DeclaredTrackerRowsInterface $rows,
        private readonly TrackerPatternFactoryInterface $patterns,
        private readonly DeclaredTrackerFactoryInterface $declaredTrackers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function all(): array
    {
        $declared = [];
        foreach ($this->rows->declared() as $row) {
            $kind = StorageKind::tryFrom($row['storage_kind']);
            if ($kind === null) {
                continue;
            }
            try {
                $declared[] = $this->declaredTrackers->create(
                    $this->patterns->create($row['pattern']),
                    $kind,
                    $row['category_code'],
                    $row['is_required']
                );
            } catch (InvalidPatternException) {
                continue;
            }
        }

        return $declared;
    }
}
