<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake;

use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitCounterInterface;

/**
 * Records every report it is asked to count
 */
class HitCounterFake implements HitCounterInterface
{
    /**
     * @var list<array{
     *     storeId: int,
     *     entries: list<array{rule: int, address: string}>,
     *     path: string,
     *     first: bool,
     *     sample: float
     * }>
     */
    public array $counted = [];

    public function count(int $storeId, array $entries, string $path, bool $first, float $sample): void
    {
        $this->counted[] = [
            'storeId' => $storeId,
            'entries' => $entries,
            'path' => $path,
            'first' => $first,
            'sample' => $sample,
        ];
    }
}
