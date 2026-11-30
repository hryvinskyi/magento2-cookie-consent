<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The observations as the observation table holds them, one query a read
 *
 * A row whose storage kind, status or evidence is not a value the module knows was edited by hand; it reads as
 * absent rather than as something the module never stores.
 */
class ObservationRepository implements ObservationRepositoryInterface
{
    /**
     * @param ObservationRowsInterface $rows
     * @param ObservationRowMapper $mapper
     */
    public function __construct(
        private readonly ObservationRowsInterface $rows,
        private readonly ObservationRowMapper $mapper
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getById(int $id): ObservationInterface
    {
        $row = $this->rows->byId($id);

        return ($row === null ? null : $this->mapper->observation($row))
            ?? throw new NoSuchEntityException(__('The observation with ID "%1" does not exist.', $id));
    }

    /**
     * @inheritDoc
     */
    public function find(StorageKind $kind, string $name): ?ObservationInterface
    {
        $row = $this->rows->byName($kind, $name);

        return $row === null ? null : $this->mapper->observation($row);
    }
}
