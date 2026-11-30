<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Observation;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Reads observations out of the table fake, as the repository reads the table
 *
 * @phpstan-import-type ObservationRow from \Hryvinskyi\CookieConsent\Model\Observation\ObservationRowsInterface
 */
class ObservationRepositoryFake implements ObservationRepositoryInterface
{
    public function __construct(private readonly ObservationTableFake $table)
    {
    }

    public function getById(int $id): ObservationInterface
    {
        $row = $this->table->rows[$id] ?? null;

        return $row === null
            ? throw new NoSuchEntityException(__('The observation with ID "%1" does not exist.', $id))
            : $this->observation($row);
    }

    public function find(StorageKind $kind, string $name): ?ObservationInterface
    {
        $row = $this->table->row($kind, $name);

        return $row === null ? null : $this->observation($row);
    }

    /**
     * @param ObservationRow $row
     */
    private function observation(array $row): ObservationInterface
    {
        return new Observation(
            $row['observation_id'],
            StorageKind::from($row['storage_kind']),
            $row['name'],
            ObservationStatus::from($row['status']),
            Evidence::from($row['evidence']),
            $row['days_seen'],
            $row['first_seen_on'],
            $row['last_seen_on'],
            $row['path'],
            $row['initiator'],
            $row['tracker_id'],
            $row['is_auto_barred']
        );
    }
}
