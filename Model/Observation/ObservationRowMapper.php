<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * Turns a row of the observation table into an observation
 *
 * A row whose storage kind, status or evidence is not a value the module knows was edited by hand; it reads as
 * absent rather than as something the module never stores.
 *
 * @phpstan-import-type ObservationRow from ObservationRowsInterface
 */
class ObservationRowMapper
{
    /**
     * @param ObservationInterfaceFactory $observationFactory
     */
    public function __construct(private readonly ObservationInterfaceFactory $observationFactory)
    {
    }

    /**
     * The observation a row holds; null when the row holds a value the module never stores
     *
     * @param ObservationRow $row
     * @return ObservationInterface|null
     */
    public function observation(array $row): ?ObservationInterface
    {
        $kind = StorageKind::tryFrom($row['storage_kind']);
        $status = ObservationStatus::tryFrom($row['status']);
        $evidence = Evidence::tryFrom($row['evidence']);
        if ($kind === null || $status === null || $evidence === null) {
            return null;
        }

        return $this->observationFactory->create([
            'id' => $row['observation_id'],
            'storageKind' => $kind,
            'name' => $row['name'],
            'status' => $status,
            'evidence' => $evidence,
            'daysSeen' => $row['days_seen'],
            'firstSeenOn' => $row['first_seen_on'],
            'lastSeenOn' => $row['last_seen_on'],
            'path' => $row['path'],
            'initiator' => $row['initiator'],
            'trackerId' => $row['tracker_id'],
            'autoBarred' => $row['is_auto_barred'],
        ]);
    }
}
