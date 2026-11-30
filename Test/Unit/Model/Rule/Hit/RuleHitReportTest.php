<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit;

use Hryvinskyi\CookieConsent\Model\Client\ClientThrottle;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationReport;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecorder;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\HitEntries;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\RuleHitReport;
use Hryvinskyi\CookieConsent\Model\Visit\VisitReport;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report\Fake\BrowserReportSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\FingerprintFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\RateLimiterFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake\HitCounterFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake\HitRefusalsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake\HitRefused;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Hit\Fake\RuleHitSettingsFake;
use PHPUnit\Framework\TestCase;

/**
 * Each step of taking a rule hit report, in order: answered and ignored where nothing is to be counted (a test
 * request among them), the hits checked, the caller and the store throttled in windows of their own, then counted
 * with the sample read when the report arrived — never after a refusal
 */
class RuleHitReportTest extends TestCase
{
    private const STORE = 3;
    private const HIT = '7 https://cdn.example.net/tag.js';

    /**
     * @var RequestFake
     */
    private RequestFake $request;
    /**
     * @var ConsentSettingsFake
     */
    private ConsentSettingsFake $consent;
    /**
     * @var ConsentActivityFake
     */
    private ConsentActivityFake $activity;
    /**
     * @var BrowserReportSettingsFake
     */
    private BrowserReportSettingsFake $reports;
    /**
     * @var RateLimiterFake
     */
    private RateLimiterFake $throttle;
    /**
     * @var HitCounterFake
     */
    private HitCounterFake $counter;

    protected function setUp(): void
    {
        $this->request = new RequestFake(self::STORE);
        $this->consent = new ConsentSettingsFake();
        $this->activity = new ConsentActivityFake($this->consent);
        $this->reports = new BrowserReportSettingsFake(4, 90, 0.25);
        $this->throttle = new RateLimiterFake();
        $this->counter = new HitCounterFake();
    }

    public function testAReportIsCountedWithTheParsedHitsThePathTheFirstFlagAndTheSample(): void
    {
        self::assertTrue($this->service()->report([self::HIT, '40 '], '/journal/waxing', true));

        self::assertSame([[
            'storeId' => self::STORE,
            'entries' => [
                ['rule' => 7, 'address' => 'https://cdn.example.net/tag.js'],
                ['rule' => 40, 'address' => ''],
            ],
            'path' => '/journal/waxing',
            'first' => true,
            'sample' => 0.25,
        ]], $this->counter->counted);
    }

    public function testFirstIsFalseUnlessSaid(): void
    {
        $this->service()->report([self::HIT], '/');

        self::assertFalse($this->counter->counted[0]['first'] ?? true);
    }

    public function testWithTheModuleOffForTheStoreTheReportIsAnsweredTrueAndNothingElseHappens(): void
    {
        $this->consent->disabledStores = [self::STORE];

        self::assertTrue($this->service()->report(['junk'], '/'));
        $this->assertNothingHappened();
    }

    public function testOnTheAdminStoreTheReportIsAnsweredTrueAndNothingElseHappens(): void
    {
        $this->request->storeId = 0;

        self::assertTrue($this->service()->report([self::HIT], '/'));
        $this->assertNothingHappened();
        self::assertSame(0, $this->consent->reads, 'The admin store is never asked about.');
    }

    public function testWithASampleOfZeroTheReportIsAnsweredTrueAndNothingElseHappens(): void
    {
        $this->reports->sample = 0.0;

        self::assertTrue($this->service()->report(['junk'], '/'));
        $this->assertNothingHappened();
    }

    public function testATestRequestIsAnsweredTrueAndNeverCounted(): void
    {
        $this->activity->testMode = true;
        $this->activity->testRequest = true;

        self::assertTrue($this->service()->report([self::HIT], '/', true));
        $this->assertNothingHappened();
    }

    public function testATestRequestIsNotCountedEvenWhereTheModuleIsOnlyOnForTesters(): void
    {
        $this->consent->disabledStores = [self::STORE];
        $this->activity->testMode = true;
        $this->activity->testRequest = true;

        self::assertTrue($this->service()->report([self::HIT], '/', true));
        $this->assertNothingHappened();
    }

    public function testMalformedHitsAreABadRequestAndNothingIsThrottledOrCounted(): void
    {
        $refusal = $this->refusal(fn () => $this->service()->report([self::HIT, '7'], '/'));

        self::assertSame(400, $refusal->status);
        $this->assertNothingHappened();
    }

    public function testMoreThanTwentyHitsAreABadRequest(): void
    {
        $refusal = $this->refusal(fn () => $this->service()->report(array_fill(0, 21, self::HIT), '/'));

        self::assertSame(400, $refusal->status);
        $this->assertNothingHappened();
    }

    public function testTheCallerThenTheStoreAreCountedInWindowsOfTheirOwnWithTheHitLimits(): void
    {
        $this->service()->report([self::HIT], '/');

        self::assertSame(
            [
                ['bucket' => 'rule_hit_client', 'subject' => 'client-subject', 'limit' => 5, 'window' => 60],
                ['bucket' => 'rule_hit_store', 'subject' => (string) self::STORE, 'limit' => 500, 'window' => 60],
            ],
            $this->throttle->hits
        );
    }

    public function testACallerOverItsLimitIsTooManyRequestsAndIsNotCountedAgainstTheStore(): void
    {
        $this->throttle->refusing = [RuleHitReport::CLIENT_BUCKET];

        $refusal = $this->refusal(fn () => $this->service()->report([self::HIT], '/'));

        self::assertSame(429, $refusal->status);
        self::assertCount(1, $this->throttle->hits);
        self::assertSame([], $this->counter->counted);
    }

    public function testAStoreOverItsLimitIsTooManyRequestsAndNothingIsCounted(): void
    {
        $this->throttle->refusing = [RuleHitReport::STORE_BUCKET];

        $refusal = $this->refusal(fn () => $this->service()->report([self::HIT], '/'));

        self::assertSame(429, $refusal->status);
        self::assertCount(2, $this->throttle->hits);
        self::assertSame([], $this->counter->counted);
    }

    public function testTheBucketsAreNoneOfTheOtherReports(): void
    {
        $theirs = [
            ConsentRecorder::CLIENT_BUCKET,
            ConsentRecorder::STORE_BUCKET,
            ObservationReport::CLIENT_BUCKET,
            ObservationReport::STORE_BUCKET,
            VisitReport::CLIENT_BUCKET,
            VisitReport::STORE_BUCKET,
        ];

        self::assertNotContains(RuleHitReport::CLIENT_BUCKET, $theirs);
        self::assertNotContains(RuleHitReport::STORE_BUCKET, $theirs);
        self::assertNotSame(RuleHitReport::CLIENT_BUCKET, RuleHitReport::STORE_BUCKET);
    }

    private function assertNothingHappened(): void
    {
        self::assertSame([], $this->throttle->hits, 'Nothing is throttled.');
        self::assertSame([], $this->counter->counted, 'Nothing is counted.');
    }

    /**
     * @param callable(): mixed $call
     * @return HitRefused
     */
    private function refusal(callable $call): HitRefused
    {
        try {
            $call();
        } catch (HitRefused $refused) {
            return $refused;
        }
        self::fail('Nothing was refused.');
    }

    private function service(): RuleHitReport
    {
        return new RuleHitReport(
            $this->request,
            $this->activity,
            $this->reports,
            new RuleHitSettingsFake(5, 500),
            new FingerprintFake(),
            new ClientThrottle($this->throttle),
            new HitEntries(),
            new HitRefusalsFake(),
            $this->counter
        );
    }
}
