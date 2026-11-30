<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Model\Record\PagePath;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitCounter;
use Hryvinskyi\CookieConsent\Model\Statistics\SampleWeight;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake\HitCountsFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A checked report counts each rule once, each distinct address of a rule once with its page, and the session once
 * on its first report — on today's UTC day and weighed by the sample; a failure is logged without what was reported
 */
class HitCounterTest extends TestCase
{
    private const STORE = 3;
    private const ENTRY = ['rule' => 7, 'address' => 'https://cdn.example.net/a.js'];

    /** 2026-11-15 23:59:59 UTC */
    private const LATE_IN_THE_DAY = 1794787199;

    /**
     * @var HitCountsFake
     */
    private HitCountsFake $counts;
    /**
     * @var ClockFake
     */
    private ClockFake $clock;
    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->counts = new HitCountsFake();
        $this->clock = new ClockFake(self::LATE_IN_THE_DAY);
        $this->logger = new LoggerFake();
    }

    public function testEachRuleOnceEachAddressOfARuleOnceAndTheSessionOnItsFirstReport(): void
    {
        $this->counter()->count(self::STORE, [
            ['rule' => 7, 'address' => 'https://cdn.example.net/a.js'],
            ['rule' => 7, 'address' => 'https://cdn.example.net/b.js'],
            ['rule' => 12, 'address' => 'https://video.example.net/embed/1'],
            ['rule' => 7, 'address' => 'https://cdn.example.net/a.js'],
        ], '/journal/waxing', true, 0.1);

        self::assertSame([
            ['hits', '2026-11-15', self::STORE, [7, 12], 10],
            ['seen', 7, 'https://cdn.example.net/a.js', '/journal/waxing', '2026-11-15', 10, 5, 3],
            ['seen', 7, 'https://cdn.example.net/b.js', '/journal/waxing', '2026-11-15', 10, 5, 3],
            ['seen', 12, 'https://video.example.net/embed/1', '/journal/waxing', '2026-11-15', 10, 5, 3],
            ['report', '2026-11-15', self::STORE, 10],
        ], $this->counts->calls);
    }

    public function testAnInlineScriptsHitCountsTheRuleAndNoAddress(): void
    {
        $this->counter()->count(self::STORE, [['rule' => 40, 'address' => '']], '/', false, 1.0);

        self::assertSame([['hits', '2026-11-15', self::STORE, [40], 1]], $this->counts->calls);
    }

    public function testALaterReportOfTheSessionCountsNoSession(): void
    {
        $this->counter()->count(self::STORE, [['rule' => 7, 'address' => '']], '/', false, 0.1);

        self::assertNotContains('report', array_column($this->counts->calls, 0));
    }

    public function testAFirstReportWithoutHitsCountsOnlyTheSession(): void
    {
        $this->counter()->count(self::STORE, [], '/', true, 0.1);

        self::assertSame([['report', '2026-11-15', self::STORE, 10]], $this->counts->calls);
    }

    public function testTheDayIsTheUtcDateOfTheServersClock(): void
    {
        $this->clock->now = self::LATE_IN_THE_DAY + 1;

        $this->counter()->count(self::STORE, [['rule' => 7, 'address' => '']], '/', false, 0.1);

        self::assertSame('2026-11-16', $this->counts->calls[0][1] ?? null);
    }

    /**
     * @return array<string, array{float, int}>
     */
    public static function weights(): array
    {
        return [
            'every session' => [1.0, 1],
            'a tenth' => [0.1, 10],
            'a hundredth' => [0.01, 100],
            'two thirds, never below one' => [0.67, 1],
        ];
    }

    #[DataProvider('weights')]
    public function testEveryCountWeighsTheSessionsTheSampleStandsFor(float $sample, int $weight): void
    {
        $this->counter()->count(self::STORE, [self::ENTRY], '/', true, $sample);

        self::assertSame([$weight, $weight, $weight], [
            $this->counts->calls[0][4] ?? null,
            $this->counts->calls[1][5] ?? null,
            $this->counts->calls[2][3] ?? null,
        ]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function notPages(): array
    {
        return [
            'empty' => [''],
            'no leading slash' => ['journal/waxing'],
            'a query string' => ['/search?q=visitor@example.org'],
            'a fragment' => ['/page#token'],
            'a control character' => ["/page\n"],
            'longer than 255 bytes' => ['/' . str_repeat('p', 255)],
        ];
    }

    #[DataProvider('notPages')]
    public function testAPathThatIsNoPagePathIsKeptAsNoPage(string $path): void
    {
        $this->counter()->count(self::STORE, [self::ENTRY], $path, false, 1.0);

        self::assertSame('', $this->counts->calls[1][3] ?? null);
    }

    public function testAFailureIsLoggedWithoutItsMessageAndNeverThrown(): void
    {
        $this->counts->failure = new \RuntimeException('https://cdn.example.net/a.js?uid=secret');

        $this->counter()->count(self::STORE, [self::ENTRY], '/', true, 1.0);

        self::assertCount(1, $this->logger->records);
        $logged = (string) json_encode($this->logger->records);
        self::assertStringNotContainsString('secret', $logged);
        self::assertStringNotContainsString('cdn.example.net', $logged);
        self::assertSame(\RuntimeException::class, $this->logger->records[0]['context']['exception_class'] ?? null);
    }

    private function counter(): HitCounter
    {
        return new HitCounter(new SampleWeight(), new PagePath(), $this->counts, $this->clock, $this->logger);
    }
}
