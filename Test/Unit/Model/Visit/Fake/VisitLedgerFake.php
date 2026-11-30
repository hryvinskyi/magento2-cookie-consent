<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake;

use Hryvinskyi\CookieConsent\Api\Data\VisitKind;
use Hryvinskyi\CookieConsent\Model\Visit\VisitLedgerInterface;

/**
 * Records every addition it is asked for
 */
class VisitLedgerFake implements VisitLedgerInterface
{
    /**
     * @var list<array{day: string, storeId: int, kind: VisitKind, visits: int}>
     */
    public array $added = [];

    public function add(string $day, int $storeId, VisitKind $kind, int $visits): void
    {
        $this->added[] = ['day' => $day, 'storeId' => $storeId, 'kind' => $kind, 'visits' => $visits];
    }
}
