<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report\Fake;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationReporterInterface;

/**
 * Records every report it is handed, as it was handed
 */
class ReporterFake implements ObservationReporterInterface
{
    /**
     * @var list<array{
     *     storeId: int,
     *     names: list<string>,
     *     kind: StorageKind,
     *     evidence: Evidence,
     *     path: string,
     *     initiator: string
     * }>
     */
    public array $reports = [];

    public function report(
        int $storeId,
        array $names,
        StorageKind $kind,
        Evidence $evidence,
        string $path = '',
        string $initiator = ''
    ): void {
        $this->reports[] = [
            'storeId' => $storeId,
            'names' => $names,
            'kind' => $kind,
            'evidence' => $evidence,
            'path' => $path,
            'initiator' => $initiator,
        ];
    }
}
