<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake;

use Hryvinskyi\CookieConsent\Model\Visit\VisitRowsInterface;

/**
 * Answers the rows a test gives and records every range it was asked for
 *
 * @phpstan-import-type VisitDayRow from VisitRowsInterface
 * @phpstan-import-type VisitStoreRow from VisitRowsInterface
 */
class VisitRowsFake implements VisitRowsInterface
{
    /**
     * @var list<array{0: string, 1: string, 2: int|null}>
     */
    public array $asked = [];

    /**
     * @param list<VisitDayRow> $dayRows
     * @param list<VisitStoreRow> $storeRows
     */
    public function __construct(public array $dayRows = [], public array $storeRows = [])
    {
    }

    public function perDay(string $from, string $to, ?int $storeId): array
    {
        $this->asked[] = [$from, $to, $storeId];

        return $this->dayRows;
    }

    public function perStore(string $from, string $to): array
    {
        $this->asked[] = [$from, $to, null];

        return $this->storeRows;
    }
}
