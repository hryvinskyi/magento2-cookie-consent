<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake;

use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Observation\SightingCountsInterface;

/**
 * Records every count it is asked to make, in order, or meets the failure a test sets
 */
class SightingCountsFake implements SightingCountsInterface
{
    /**
     * @var list<array<string, mixed>>
     */
    public array $calls = [];

    public function __construct(public ?\Throwable $failure = null)
    {
    }

    public function addDays(
        StorageKind $kind,
        array $names,
        string $day,
        int $storeId,
        ObservationState $state,
        int $weight
    ): void {
        $this->fail();
        $this->calls[] = [
            'call' => 'days',
            'kind' => $kind,
            'names' => $names,
            'day' => $day,
            'storeId' => $storeId,
            'state' => $state,
            'weight' => $weight,
        ];
    }

    public function addPages(
        StorageKind $kind,
        array $names,
        string $path,
        string $day,
        int $weight,
        int $maxPages
    ): void {
        $this->calls[] = [
            'call' => 'pages',
            'kind' => $kind,
            'names' => $names,
            'path' => $path,
            'day' => $day,
            'weight' => $weight,
            'maxPages' => $maxPages,
        ];
    }

    public function addReport(string $day, int $storeId, int $weight): void
    {
        $this->fail();
        $this->calls[] = ['call' => 'report', 'day' => $day, 'storeId' => $storeId, 'weight' => $weight];
    }

    /**
     * The calls of one kind
     *
     * @param string $call
     * @return list<array<string, mixed>>
     */
    public function of(string $call): array
    {
        return array_values(array_filter($this->calls, static fn (array $each): bool => $each['call'] === $call));
    }

    private function fail(): void
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }
    }
}
