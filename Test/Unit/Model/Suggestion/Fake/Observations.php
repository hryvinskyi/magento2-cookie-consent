<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\ObservationRepositoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Observation;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The inbox as a list of real observation values, by id
 */
class Observations implements ObservationRepositoryInterface
{
    /**
     * @var array<int, ObservationInterface>
     */
    public array $byId = [];

    /**
     * A waiting observation, kept
     */
    public function add(
        int $id,
        string $name,
        StorageKind $kind = StorageKind::Cookie,
        ObservationStatus $status = ObservationStatus::Waiting,
        Evidence $evidence = Evidence::Browser,
        int $daysSeen = 1,
        bool $barred = false
    ): ObservationInterface {
        return $this->byId[$id] = self::observation($id, $name, $kind, $status, $evidence, $daysSeen, null, $barred);
    }

    /**
     * Keep the observation with the status, tracker and bar changed, as a status change in the table would
     */
    public function change(int $id, ObservationStatus $status, ?int $trackerId, bool $barred): void
    {
        $was = $this->getById($id);
        $this->byId[$id] = self::observation(
            $id,
            $was->getName(),
            $was->getStorageKind(),
            $status,
            $was->getEvidence(),
            $was->getDaysSeen(),
            $trackerId,
            $barred
        );
    }

    /**
     * A real observation value, not kept
     */
    public static function observation(
        int $id,
        string $name,
        StorageKind $kind = StorageKind::Cookie,
        ObservationStatus $status = ObservationStatus::Waiting,
        Evidence $evidence = Evidence::Browser,
        int $daysSeen = 1,
        ?int $trackerId = null,
        bool $barred = false
    ): ObservationInterface {
        return new Observation(
            $id,
            $kind,
            $name,
            $status,
            $evidence,
            $daysSeen,
            '2026-11-01',
            '2026-11-13',
            '',
            '',
            $trackerId,
            $barred
        );
    }

    public function getById(int $id): ObservationInterface
    {
        return $this->byId[$id]
            ?? throw new NoSuchEntityException(__('The observation with ID "%1" does not exist.', $id));
    }

    public function find(StorageKind $kind, string $name): ?ObservationInterface
    {
        foreach ($this->byId as $observation) {
            if ($observation->getStorageKind() === $kind && $observation->getName() === $name) {
                return $observation;
            }
        }

        return null;
    }
}
