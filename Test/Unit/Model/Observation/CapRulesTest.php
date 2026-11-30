<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Model\Observation\CapRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which waiting rows a new name may push out, in which order, and up to how many days seen
 *
 * Which row of those goes, ties included, is pinned row by row by the reporter's cap table.
 */
class CapRulesTest extends TestCase
{
    /**
     * @return array<string, array{Evidence, int, list<array{evidence: Evidence, maxDays: int|null}>}>
     */
    public static function plans(): array
    {
        return [
            'a new browser name: only browser rows seen on no more days' => [
                Evidence::Browser,
                1,
                [['evidence' => Evidence::Browser, 'maxDays' => 1]],
            ],
            'a browser name seen on three days: browser rows up to three days' => [
                Evidence::Browser,
                3,
                [['evidence' => Evidence::Browser, 'maxDays' => 3]],
            ],
            'a new server name: any browser row, then server rows seen on no more days' => [
                Evidence::Server,
                1,
                [
                    ['evidence' => Evidence::Browser, 'maxDays' => null],
                    ['evidence' => Evidence::Server, 'maxDays' => 1],
                ],
            ],
            'a server name seen on two days: any browser row, then server rows up to two days' => [
                Evidence::Server,
                2,
                [
                    ['evidence' => Evidence::Browser, 'maxDays' => null],
                    ['evidence' => Evidence::Server, 'maxDays' => 2],
                ],
            ],
        ];
    }

    /**
     * @param Evidence $evidence
     * @param int $daysSeen
     * @param list<array{evidence: Evidence, maxDays: int|null}> $plan
     */
    #[DataProvider('plans')]
    public function testTheCandidatesFollowTheTable(Evidence $evidence, int $daysSeen, array $plan): void
    {
        self::assertSame($plan, (new CapRules())->candidates($evidence, $daysSeen));
    }

    public function testABrowserNameNeverReachesAServerRow(): void
    {
        foreach ([1, 5, 100] as $days) {
            foreach ((new CapRules())->candidates(Evidence::Browser, $days) as $candidate) {
                self::assertSame(Evidence::Browser, $candidate['evidence']);
            }
        }
    }
}
