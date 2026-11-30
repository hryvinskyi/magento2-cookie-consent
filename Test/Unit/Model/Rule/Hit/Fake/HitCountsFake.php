<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake;

use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitCountsInterface;

/**
 * Records every count it is asked to add, in order; throws from every call once told to
 */
class HitCountsFake implements HitCountsInterface
{
    /**
     * @var list<list<mixed>>
     */
    public array $calls = [];

    /**
     * @param \Throwable|null $failure
     */
    public function __construct(public ?\Throwable $failure = null)
    {
    }

    public function addHits(string $day, int $storeId, array $ruleIds, int $weight): void
    {
        $this->fail();
        $this->calls[] = ['hits', $day, $storeId, $ruleIds, $weight];
    }

    public function addSeen(
        int $ruleId,
        string $address,
        string $path,
        string $day,
        int $weight,
        int $maxAddresses,
        int $maxPaths
    ): void {
        $this->fail();
        $this->calls[] = ['seen', $ruleId, $address, $path, $day, $weight, $maxAddresses, $maxPaths];
    }

    public function addReport(string $day, int $storeId, int $weight): void
    {
        $this->fail();
        $this->calls[] = ['report', $day, $storeId, $weight];
    }

    /**
     * @return void
     * @throws \Throwable
     */
    private function fail(): void
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }
    }
}
