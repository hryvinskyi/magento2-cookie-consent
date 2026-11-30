<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Visit;

use Hryvinskyi\CookieConsent\Api\Data\VisitKind;
use Hryvinskyi\CookieConsent\Model\Client\ClientThrottle;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationReport;
use Hryvinskyi\CookieConsent\Model\Record\ConsentRecorder;
use Hryvinskyi\CookieConsent\Model\Statistics\SampleWeight;
use Hryvinskyi\CookieConsent\Model\Visit\VisitReport;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report\Fake\BrowserReportSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\FingerprintFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\RateLimiterFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\VisitLedgerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\VisitRefusalsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\VisitRefused;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\VisitSettingsFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Each step of taking a visit report, in order: answered and ignored where nothing is to be counted (a test
 * request among them), the kind checked, the caller and the store throttled in windows of their own, and today's
 * count of the store and kind raised by the weight the sample gives — never after a refusal
 */
class VisitReportTest extends TestCase
{
    private const STORE = 3;

    /** 2026-11-15 23:59:59 UTC */
    private const LATE_IN_THE_DAY = 1794787199;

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
     * @var VisitSettingsFake
     */
    private VisitSettingsFake $visits;

    /**
     * @var BrowserReportSettingsFake
     */
    private BrowserReportSettingsFake $reports;

    /**
     * @var RateLimiterFake
     */
    private RateLimiterFake $throttle;

    /**
     * @var VisitLedgerFake
     */
    private VisitLedgerFake $ledger;

    protected function setUp(): void
    {
        $this->request = new RequestFake(self::STORE, now: self::LATE_IN_THE_DAY);
        $this->consent = new ConsentSettingsFake();
        $this->activity = new ConsentActivityFake($this->consent);
        $this->visits = new VisitSettingsFake(true, 5, 400);
        $this->reports = new BrowserReportSettingsFake(4, 90, 0.1);
        $this->throttle = new RateLimiterFake();
        $this->ledger = new VisitLedgerFake();
    }

    public function testAReportRaisesTodaysCountOfTheStoreAndKindByTheWeightAndIsAnsweredTrue(): void
    {
        self::assertTrue($this->service()->report('returning'));

        self::assertSame(
            [['day' => '2026-11-15', 'storeId' => self::STORE, 'kind' => VisitKind::Returning, 'visits' => 10]],
            $this->ledger->added
        );
    }

    public function testTheDayIsTheUtcDateOfTheServersClock(): void
    {
        $this->request->now = self::LATE_IN_THE_DAY + 1;

        $this->service()->report('asked');

        self::assertSame('2026-11-16', $this->ledger->added[0]['day'] ?? null);
    }

    /**
     * @return array<string, array{string, VisitKind}>
     */
    public static function kinds(): array
    {
        return [
            'asked' => ['asked', VisitKind::Asked],
            'signal' => ['signal', VisitKind::Signal],
            'returning' => ['returning', VisitKind::Returning],
        ];
    }

    #[DataProvider('kinds')]
    public function testEveryVisitKindIsCountedAsItself(string $kind, VisitKind $counted): void
    {
        $this->service()->report($kind);

        self::assertSame($counted, $this->ledger->added[0]['kind'] ?? null);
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
            'three tenths, rounded' => [0.3, 3],
            'two thirds, never below one' => [0.67, 1],
        ];
    }

    #[DataProvider('weights')]
    public function testAReportWeighsTheVisitsTheSampleStandsFor(float $sample, int $weight): void
    {
        $this->reports->sample = $sample;

        $this->service()->report('asked');

        self::assertSame($weight, $this->ledger->added[0]['visits'] ?? null);
    }

    public function testWithCountingOffTheReportIsAnsweredTrueAndNothingElseHappens(): void
    {
        $this->visits->counting = false;

        self::assertTrue($this->service()->report('no_such_kind'));
        $this->assertNothingHappened();
    }

    public function testWithASampleOfZeroTheReportIsAnsweredTrueAndNothingElseHappens(): void
    {
        $this->reports->sample = 0.0;

        self::assertTrue($this->service()->report('asked'));
        $this->assertNothingHappened();
    }

    public function testWithTheModuleOffForTheStoreTheReportIsAnsweredTrueAndNothingElseHappens(): void
    {
        $this->consent->disabledStores = [self::STORE];

        self::assertTrue($this->service()->report('asked'));
        $this->assertNothingHappened();
    }

    public function testOnTheAdminStoreTheReportIsAnsweredTrueAndNothingElseHappens(): void
    {
        $this->request->storeId = 0;

        self::assertTrue($this->service()->report('asked'));
        $this->assertNothingHappened();
        self::assertSame(0, $this->consent->reads, 'The admin store is never asked about.');
    }

    public function testATestRequestIsAnsweredTrueAndNeverCounted(): void
    {
        $this->activity->testMode = true;
        $this->activity->testRequest = true;

        self::assertTrue($this->service()->report('asked'));
        $this->assertNothingHappened();
    }

    public function testATestRequestIsNotCountedEvenWhereTheModuleIsOnlyOnForTesters(): void
    {
        $this->consent->disabledStores = [self::STORE];
        $this->activity->testMode = true;
        $this->activity->testRequest = true;

        self::assertTrue($this->service()->report('asked'));
        $this->assertNothingHappened();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function notKinds(): array
    {
        return [
            'nothing' => [''],
            'another case' => ['Asked'],
            'a method' => ['accept_all'],
            'padded' => [' asked'],
        ];
    }

    #[DataProvider('notKinds')]
    public function testAKindThatIsNotAVisitKindIsABadRequestAndNothingIsCounted(string $kind): void
    {
        $refusal = $this->refusal(fn () => $this->service()->report($kind));

        self::assertSame(400, $refusal->status);
        $this->assertNothingHappened();
    }

    public function testTheCallerThenTheStoreAreCountedInWindowsOfTheirOwnWithTheVisitLimits(): void
    {
        $this->service()->report('asked');

        self::assertSame(
            [
                ['bucket' => 'visit_client', 'subject' => 'client-subject', 'limit' => 5, 'window' => 60],
                ['bucket' => 'visit_store', 'subject' => (string) self::STORE, 'limit' => 400, 'window' => 60],
            ],
            $this->throttle->hits
        );
    }

    public function testACallerOverItsLimitIsTooManyRequestsAndIsNotCountedAgainstTheStore(): void
    {
        $this->throttle->refusing = [VisitReport::CLIENT_BUCKET];

        $refusal = $this->refusal(fn () => $this->service()->report('asked'));

        self::assertSame(429, $refusal->status);
        self::assertCount(1, $this->throttle->hits);
        self::assertSame([], $this->ledger->added);
    }

    public function testAStoreOverItsLimitIsTooManyRequestsAndNothingIsCounted(): void
    {
        $this->throttle->refusing = [VisitReport::STORE_BUCKET];

        $refusal = $this->refusal(fn () => $this->service()->report('asked'));

        self::assertSame(429, $refusal->status);
        self::assertCount(2, $this->throttle->hits);
        self::assertSame([], $this->ledger->added);
    }

    public function testTheBucketsAreNeitherTheDecisionsNorTheObservations(): void
    {
        $theirs = [
            ConsentRecorder::CLIENT_BUCKET,
            ConsentRecorder::STORE_BUCKET,
            ObservationReport::CLIENT_BUCKET,
            ObservationReport::STORE_BUCKET,
        ];

        self::assertNotContains(VisitReport::CLIENT_BUCKET, $theirs);
        self::assertNotContains(VisitReport::STORE_BUCKET, $theirs);
        self::assertNotSame(VisitReport::CLIENT_BUCKET, VisitReport::STORE_BUCKET);
    }

    /**
     * Neither the throttle nor the counts were reached
     *
     * @return void
     */
    private function assertNothingHappened(): void
    {
        self::assertSame([], $this->throttle->hits, 'Nothing is throttled.');
        self::assertSame([], $this->ledger->added, 'Nothing is counted.');
    }

    /**
     * The refusal the call raises
     *
     * @param callable(): mixed $call
     * @return VisitRefused
     */
    private function refusal(callable $call): VisitRefused
    {
        try {
            $call();
        } catch (VisitRefused $refused) {
            return $refused;
        }
        self::fail('Nothing was refused.');
    }

    private function service(): VisitReport
    {
        return new VisitReport(
            $this->request,
            $this->activity,
            $this->visits,
            $this->reports,
            new FingerprintFake(),
            new ClientThrottle($this->throttle),
            $this->request,
            $this->ledger,
            new VisitRefusalsFake(),
            new SampleWeight()
        );
    }
}
