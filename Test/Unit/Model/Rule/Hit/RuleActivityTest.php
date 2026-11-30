<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Model\Observation\Sighting\FlaggedHost;
use Hryvinskyi\CookieConsent\Model\Observation\SightingShare;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitPeriods;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\RegistrableHost;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\ReplacementHost;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\RuleActivity;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\StaleRule;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake\VisitStatisticsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake\HitRowsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake\ObservationFlagsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake\RuleActivityFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake\SeenAddressFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * Every stored rule's hits over the period as a share of the visits while they were counted throughout, else of the
 * sessions that reported; its recent addresses; and whether it went stale, with the host that probably replaced it
 */
class RuleActivityTest extends TestCase
{
    /** 2026-11-15 12:00 UTC */
    private const NOW = 1794744000;
    private const DAY = 86400;

    /**
     * @var VisitStatisticsFake
     */
    private VisitStatisticsFake $visits;
    /**
     * @var HitRowsFake
     */
    private HitRowsFake $rows;
    /**
     * @var BlockingRuleRepositoryFake
     */
    private BlockingRuleRepositoryFake $rules;
    /**
     * @var ObservationFlagsFake
     */
    private ObservationFlagsFake $flags;

    protected function setUp(): void
    {
        $this->visits = new VisitStatisticsFake();
        $this->rows = new HitRowsFake();
        $this->rules = new BlockingRuleRepositoryFake([
            $this->rule(1, 'cdn.example.net', 60),
            $this->rule(2, 'video.example.net/embed/', 60, RuleTarget::EmbedSrc),
        ]);
        $this->flags = new ObservationFlagsFake();
    }

    public function testTheCountersAreReadOnceEachForTheSevenDaysAndTheThirtyDayStaleWindow(): void
    {
        $this->activity()->forRules();

        self::assertSame(
            ['reports 2026-11-09 2026-10-17', 'hits 2026-11-09 2026-10-17', 'seen 2026-11-09'],
            $this->rows->queries
        );
        self::assertSame([], $this->flags->asked, 'No rule is stale, so no host is looked for.');
    }

    public function testWithoutVisitsCountedThroughoutTheShareIsOfTheReportingSessions(): void
    {
        $this->rows->reports = ['period' => 400, 'stale' => 900];
        $this->rows->hits = [1 => ['period' => 100, 'stale' => 300]];

        $activity = $this->activity()->forRules();

        self::assertSame([1, 2], array_keys($activity));
        self::assertSame(100, $activity[1]->getHeldBack());
        self::assertSame(0.25, $activity[1]->getShare());
        self::assertSame(ShareBasis::Reports, $activity[1]->getShareBasis());
        self::assertSame(0, $activity[2]->getHeldBack(), 'A rule nothing was reported for has no hits.');
        self::assertSame(0.0, $activity[2]->getShare());
        self::assertSame(['counted 2026-11-09 2026-11-15'], $this->visits->asked, 'The visits are not read.');
    }

    public function testWithVisitsCountedThroughoutTheShareIsOfEveryVisitOfThePeriod(): void
    {
        $this->visits->counted = true;
        $this->visits->perDay = [
            '2026-11-14' => ['asked' => 600, 'returning' => 300],
            '2026-11-15' => ['signal' => 100],
        ];
        $this->rows->reports = ['period' => 50, 'stale' => 50];
        $this->rows->hits = [1 => ['period' => 60, 'stale' => 60]];

        $activity = $this->activity()->forRules();

        self::assertSame(0.06, $activity[1]->getShare());
        self::assertSame(ShareBasis::Visits, $activity[1]->getShareBasis());
    }

    public function testTheRecentAddressesAreTheRulesOwnAtMostFiveWithAtMostThreePagesEach(): void
    {
        $rows = [];
        for ($i = 1; $i <= 6; $i++) {
            $rows[] = [
                'address' => 'https://cdn.example.net/' . $i . '.js',
                'paths' => ['/a', '/b', '/c', '/d'],
                'more_paths' => 4,
                'sightings' => 10 - $i,
                'last_seen_on' => '2026-11-14',
            ];
        }
        $this->rows->seen = [1 => $rows];

        $activity = $this->activity()->forRules();

        $recent = $activity[1]->getRecent();
        self::assertCount(5, $recent);
        self::assertSame('https://cdn.example.net/1.js', $recent[0]->getAddress());
        self::assertSame(['/a', '/b', '/c'], $recent[0]->getPaths());
        self::assertSame(4, $recent[0]->getMorePaths());
        self::assertSame(9, $recent[0]->getSightings());
        self::assertSame('2026-11-14', $recent[0]->getLastSeenOn());
        self::assertSame([], $activity[2]->getRecent());
    }

    public function testAnOldActiveRuleWithoutHitsWhileReportsArrivedIsStaleAndPointsAtTheHostOfTheSameOwner(): void
    {
        $this->rules->rules = [$this->rule(1, 'static.example.net/c/old-snippet.js', 45)];
        $this->rows->reports = ['period' => 10, 'stale' => 40];
        $this->flags->hosts = [
            $this->flagged('ct.example.org'),
            $this->flagged('static.example.net'),
            $this->flagged('cdn.example.net'),
        ];

        $activity = $this->activity()->forRules();

        self::assertTrue($activity[1]->isStale());
        self::assertSame('static.example.net', $activity[1]->getLikelyReplacement());
        self::assertSame([30], $this->flags->asked, 'The hosts are read over the stale window, once.');
    }

    public function testAStaleRuleWithoutAHostOfTheSameOwnerPointsNowhere(): void
    {
        $this->rules->rules = [$this->rule(1, 'static.example.net/x.js', 45)];
        $this->rows->reports = ['period' => 10, 'stale' => 40];
        $this->flags->hosts = [$this->flagged('ct.example.org')];

        $activity = $this->activity()->forRules();

        self::assertTrue($activity[1]->isStale());
        self::assertNull($activity[1]->getLikelyReplacement());
    }

    public function testARuleThatHeldSomethingBackInTheStaleWindowIsNotStaleThoughNotInThePeriod(): void
    {
        $this->rules->rules = [$this->rule(1, 'static.example.net/x.js', 45)];
        $this->rows->reports = ['period' => 10, 'stale' => 40];
        $this->rows->hits = [1 => ['period' => 0, 'stale' => 3]];

        $activity = $this->activity()->forRules();

        self::assertFalse($activity[1]->isStale());
        self::assertNull($activity[1]->getLikelyReplacement());
        self::assertSame([], $this->flags->asked);
    }

    public function testWithoutAnyReportNoRuleIsStale(): void
    {
        $this->rules->rules = [$this->rule(1, 'static.example.net/x.js', 45)];

        self::assertFalse($this->activity()->forRules()[1]->isStale());
    }

    public function testARuleThatIsOffIsNeverStale(): void
    {
        $this->rules->rules = [$this->rule(1, 'static.example.net/x.js', 45, RuleTarget::ScriptSrc, false)];
        $this->rows->reports = ['period' => 10, 'stale' => 40];

        self::assertFalse($this->activity()->forRules()[1]->isStale());
    }

    public function testThePeriodMayBeOneToNinetyDays(): void
    {
        $this->activity()->forRules(90);
        self::assertSame('reports 2026-08-18 2026-10-17', $this->rows->queries[0] ?? null);

        $this->expectException(\InvalidArgumentException::class);
        $this->activity()->forRules(91);
    }

    public function testAPeriodOfNoDaysIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->activity()->forRules(0);
    }

    private function rule(
        int $id,
        string $pattern,
        int $ageDays,
        RuleTarget $target = RuleTarget::ScriptSrc,
        bool $active = true
    ): BlockingRuleFake {
        return new BlockingRuleFake(
            $target,
            $pattern,
            'marketing',
            '',
            $active,
            $id,
            createdAt: self::NOW - $ageDays * self::DAY
        );
    }

    private function flagged(string $host): FlaggedHost
    {
        return new FlaggedHost($host, ['_tracker'], ObservationState::Before, 5, 0.1, ShareBasis::Reports);
    }

    private function activity(): RuleActivity
    {
        return new RuleActivity(
            new HitPeriods(new ClockFake(self::NOW), $this->visits, new SightingShare()),
            $this->rows,
            $this->rules,
            new StaleRule(),
            new ReplacementHost($this->flags, new RegistrableHost()),
            new RuleActivityFactoryFake(),
            new SeenAddressFactoryFake()
        );
    }
}
