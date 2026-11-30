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
use Hryvinskyi\CookieConsent\Model\Observation\SightingCounterInterface;

/**
 * Records every report it is asked to count, as it was handed
 */
class SightingCounterFake implements SightingCounterInterface
{
    /**
     * @var list<array{
     *     storeId: int,
     *     names: list<string>,
     *     kind: StorageKind,
     *     path: string,
     *     state: ObservationState,
     *     first: bool
     * }>
     */
    public array $counted = [];

    public function count(
        int $storeId,
        array $names,
        StorageKind $kind,
        string $path,
        ObservationState $state,
        bool $first
    ): void {
        $this->counted[] = [
            'storeId' => $storeId,
            'names' => $names,
            'kind' => $kind,
            'path' => $path,
            'state' => $state,
            'first' => $first,
        ];
    }
}
