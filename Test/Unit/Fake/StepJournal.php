<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

/**
 * The calls of several step fakes, in the order they were made
 */
class StepJournal
{
    /**
     * @var list<array{0: string, 1: list<int>}>
     */
    public array $calls = [];

    /**
     * Record a call of the named step
     *
     * @param string $name
     * @param list<int> $storeIds
     */
    public function record(string $name, array $storeIds): void
    {
        $this->calls[] = [$name, $storeIds];
    }
}
