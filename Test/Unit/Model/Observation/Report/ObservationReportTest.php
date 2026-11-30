<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Client\ClientThrottle;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationReport;
use Hryvinskyi\CookieConsent\Model\Observation\Report\ReportField;
use Hryvinskyi\CookieConsent\Model\Observation\SightingStates;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RequestFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ObservationSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report\Fake\BrowserReportSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report\Fake\ReportRefused;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report\Fake\ReportRefusalsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report\Fake\ReporterFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake\SightingCounterFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\FingerprintFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake\RateLimiterFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Each step of taking a browser's report, in order: answered and ignored where nothing is to be taken, the storage
 * and the names checked, the caller and the store throttled in windows of their own, the names handed to the inbox
 * as a browser's sighting — always, and never after a refusal — and the report handed to the counter with the state
 * the browser named and whether it is its session's first
 */
class ObservationReportTest extends TestCase
{
    private const STORE = 3;

    /**
     * @var RequestFake
     */
    private RequestFake $request;

    /**
     * @var ConsentSettingsFake
     */
    private ConsentSettingsFake $consent;

    /**
     * @var ObservationSettingsFake
     */
    private ObservationSettingsFake $observations;

    /**
     * @var BrowserReportSettingsFake
     */
    private BrowserReportSettingsFake $reports;

    /**
     * @var RateLimiterFake
     */
    private RateLimiterFake $throttle;

    /**
     * @var ReporterFake
     */
    private ReporterFake $reporter;

    /**
     * @var SightingCounterFake
     */
    private SightingCounterFake $counter;

    protected function setUp(): void
    {
        $this->request = new RequestFake(self::STORE);
        $this->consent = new ConsentSettingsFake();
        $this->observations = new ObservationSettingsFake();
        $this->reports = new BrowserReportSettingsFake(4, 90);
        $this->throttle = new RateLimiterFake();
        $this->reporter = new ReporterFake();
        $this->counter = new SightingCounterFake();
    }

    public function testATakenReportIsCountedWithTheStateTheBrowserNamesAndWhetherItIsTheSessionsFirst(): void
    {
        $this->service()->report(['_tracker', 'ad_id'], 'cookie', '/women/tops.html', 'cdn.example', 'refused', true);

        self::assertSame(
            [[
                'storeId' => self::STORE,
                'names' => ['_tracker', 'ad_id'],
                'kind' => StorageKind::Cookie,
                'path' => '/women/tops.html',
                'state' => ObservationState::Refused,
                'first' => true,
            ]],
            $this->counter->counted
        );
    }

    /**
     * @return array<string, array{string, ObservationState}>
     */
    public static function states(): array
    {
        return [
            'before a choice' => ['before', ObservationState::Before],
            'after a refusal' => ['refused', ObservationState::Refused],
            'after something was allowed' => ['allowed', ObservationState::Allowed],
            'not said' => ['', ObservationState::Unknown],
            'a state the server does not know' => ['denied', ObservationState::Unknown],
        ];
    }

    #[DataProvider('states')]
    public function testEachStateIsCountedAsItsStateAndAnyOtherAsUnknown(string $state, ObservationState $counted): void
    {
        $this->service()->report(['_tracker'], 'cookie', '/', '', $state);

        self::assertSame($counted, $this->counter->counted[0]['state'] ?? null);
    }

    public function testAReportOfAnOlderScriptIsCountedUnderTheUnknownStateAndNotAsASessionsFirst(): void
    {
        $this->service()->report(['_tracker'], 'cookie', '/');

        self::assertSame(
            [ObservationState::Unknown, false],
            [$this->counter->counted[0]['state'] ?? null, $this->counter->counted[0]['first'] ?? null]
        );
    }

    public function testAReportIsCountedAfterTheInboxWasHandedIt(): void
    {
        $this->service()->report(['_tracker'], 'cookie', '/', '', 'before', true);

        self::assertCount(1, $this->reporter->reports);
        self::assertCount(1, $this->counter->counted);
    }

    public function testATestRequestsReportReachesTheInboxAndIsHandedToTheCounterWhichDecides(): void
    {
        $this->service(new ConsentActivityFake($this->consent, true, true))
            ->report(['_tracker'], 'cookie', '/', '', 'refused', true);

        self::assertCount(1, $this->reporter->reports);
        self::assertCount(1, $this->counter->counted);
    }

    public function testAValidReportGoesToTheInboxAsABrowsersSightingAndIsAnsweredTrue(): void
    {
        $answer = $this->service()->report(['_tracker', 'ad_id'], 'local_storage', '/women/tops.html', 'cdn.example');

        self::assertTrue($answer);
        self::assertSame(
            [[
                'storeId' => self::STORE,
                'names' => ['_tracker', 'ad_id'],
                'kind' => StorageKind::LocalStorage,
                'evidence' => Evidence::Browser,
                'path' => '/women/tops.html',
                'initiator' => 'cdn.example',
            ]],
            $this->reporter->reports
        );
    }

    public function testWithoutAnInitiatorTheInboxIsHandedAnEmptyOne(): void
    {
        $this->service()->report(['_tracker'], 'cookie', '/');

        self::assertSame('', $this->reporter->reports[0]['initiator'] ?? null);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function kinds(): array
    {
        $kinds = [];
        foreach (StorageKind::cases() as $kind) {
            $kinds[$kind->value] = [$kind->value];
        }

        return $kinds;
    }

    #[DataProvider('kinds')]
    public function testEveryStorageKindIsReportedAsABrowsersSightingAndNothingStronger(string $storage): void
    {
        $this->service()->report(['_tracker'], $storage, '/checkout?token=secret', 'evil.example');

        self::assertCount(1, $this->reporter->reports);
        self::assertSame(StorageKind::from($storage), $this->reporter->reports[0]['kind']);
        self::assertSame(Evidence::Browser, $this->reporter->reports[0]['evidence']);
    }

    public function testThePathAndTheInitiatorAreHandedOnForTheInboxToJudgeNotRefused(): void
    {
        $answer = $this->service()->report(['_tracker'], 'cookie', '/a?email=x@example.test#t', 'not a host/at all');

        self::assertTrue($answer);
        self::assertSame('/a?email=x@example.test#t', $this->reporter->reports[0]['path'] ?? null);
        self::assertSame('not a host/at all', $this->reporter->reports[0]['initiator'] ?? null);
    }

    public function testWithTheModuleOffForTheStoreTheReportIsAnsweredTrueAndNothingElseHappens(): void
    {
        $this->consent->disabledStores = [self::STORE];

        self::assertTrue($this->service()->report([42], 'no_such_kind', ''));
        $this->assertNothingHappened();
    }

    public function testOnTheAdminStoreTheReportIsAnsweredTrueAndNothingElseHappens(): void
    {
        $this->request->storeId = 0;

        self::assertTrue($this->service()->report(['_tracker'], 'cookie', '/'));
        $this->assertNothingHappened();
        self::assertSame(0, $this->consent->reads, 'The admin store is never asked about.');
    }

    public function testWithObservationsSwitchedOffTheReportIsAnsweredTrueAndNothingElseHappens(): void
    {
        $this->observations->enabled = false;

        self::assertTrue($this->service()->report(array_fill(0, 60, '_tracker'), 'cookie', '/'));
        $this->assertNothingHappened();
    }

    public function testCollectingIsAskedForTheRequestsStoreAndOffThereNothingElseHappens(): void
    {
        $this->observations->offForStores = [self::STORE];

        self::assertTrue($this->service()->report(['_tracker'], 'cookie', '/'));
        $this->assertNothingHappened();
        self::assertSame([self::STORE], $this->observations->askedStores);
    }

    public function testCollectingOffForAnotherStoreLeavesTheRequestsStoreReporting(): void
    {
        $this->observations->offForStores = [self::STORE + 1];

        self::assertTrue($this->service()->report(['_tracker'], 'cookie', '/'));
        self::assertCount(1, $this->reporter->reports);
    }

    public function testAStorageThatIsNotAStorageKindIsABadRequestNamingTheStorage(): void
    {
        $refusal = $this->refusal(fn () => $this->service()->report(['_tracker'], 'Cookie', '/'));

        self::assertSame(400, $refusal->status);
        self::assertSame(ReportField::Storage, $refusal->field);
        $this->assertNothingHappened();
    }

    public function testTheStorageIsCheckedBeforeTheNames(): void
    {
        $refusal = $this->refusal(fn () => $this->service()->report([1, 2], 'flash', '/'));

        self::assertSame(ReportField::Storage, $refusal->field);
    }

    public function testFiftyNamesAreTaken(): void
    {
        $names = array_map(static fn (int $at): string => 'name_' . $at, range(1, 50));

        self::assertTrue($this->service()->report($names, 'cookie', '/'));
        self::assertSame($names, $this->reporter->reports[0]['names'] ?? null);
    }

    public function testFiftyOneNamesAreABadRequestNamingTheNames(): void
    {
        $names = array_map(static fn (int $at): string => 'name_' . $at, range(1, 51));

        $refusal = $this->refusal(fn () => $this->service()->report($names, 'cookie', '/'));

        self::assertSame(400, $refusal->status);
        self::assertSame(ReportField::Names, $refusal->field);
        $this->assertNothingHappened();
    }

    /**
     * @return array<string, array{array<mixed>}>
     */
    public static function notTexts(): array
    {
        return [
            'a number' => [['_tracker', 7]],
            'nothing' => [[null]],
            'a list' => [['_tracker', ['nested']]],
            'a truth value' => [[true]],
            'names under keys' => [['first' => '_tracker']],
            'a list with a gap' => [[0 => '_tracker', 2 => 'ad_id']],
        ];
    }

    /**
     * @param array<mixed> $names
     */
    #[DataProvider('notTexts')]
    public function testNamesThatAreNotAListOfTextsAreABadRequestNamingTheNames(array $names): void
    {
        $refusal = $this->refusal(fn () => $this->service()->report($names, 'cookie', '/'));

        self::assertSame(400, $refusal->status);
        self::assertSame(ReportField::Names, $refusal->field);
        $this->assertNothingHappened();
    }

    public function testNoNamesAreTakenAndHandedOnAsNone(): void
    {
        self::assertTrue($this->service()->report([], 'cookie', '/'));
        self::assertSame([], $this->reporter->reports[0]['names'] ?? null);
    }

    public function testTheCallerThenTheStoreAreCountedInWindowsOfAMinuteWithTheBrowserReportLimits(): void
    {
        $this->service()->report(['_tracker'], 'cookie', '/');

        self::assertSame(
            [
                ['bucket' => 'observation_client', 'subject' => 'client-subject', 'limit' => 4, 'window' => 60],
                ['bucket' => 'observation_store', 'subject' => (string) self::STORE, 'limit' => 90, 'window' => 60],
            ],
            $this->throttle->hits
        );
    }

    public function testACallerOverItsLimitIsTooManyRequestsAndIsNotCountedAgainstTheStore(): void
    {
        $this->throttle->refusing = [ObservationReport::CLIENT_BUCKET];

        $refusal = $this->refusal(fn () => $this->service()->report(['_tracker'], 'cookie', '/'));

        self::assertSame(429, $refusal->status);
        self::assertCount(1, $this->throttle->hits);
        self::assertSame([], $this->reporter->reports);
        self::assertSame([], $this->counter->counted);
    }

    public function testAStoreOverItsLimitIsTooManyRequestsAndNothingIsReported(): void
    {
        $this->throttle->refusing = [ObservationReport::STORE_BUCKET];

        $refusal = $this->refusal(fn () => $this->service()->report(['_tracker'], 'cookie', '/'));

        self::assertSame(429, $refusal->status);
        self::assertCount(2, $this->throttle->hits);
        self::assertSame([], $this->reporter->reports);
        self::assertSame([], $this->counter->counted);
    }

    /**
     * Neither the throttle nor the inbox was reached
     *
     * @return void
     */
    private function assertNothingHappened(): void
    {
        self::assertSame([], $this->throttle->hits, 'Nothing is counted.');
        self::assertSame([], $this->reporter->reports, 'Nothing reaches the inbox.');
        self::assertSame([], $this->counter->counted, 'Nothing is counted.');
    }

    /**
     * The refusal the call raises
     *
     * @param callable(): mixed $call
     * @return ReportRefused
     */
    private function refusal(callable $call): ReportRefused
    {
        try {
            $call();
        } catch (ReportRefused $refused) {
            return $refused;
        }
        self::fail('Nothing was refused.');
    }

    private function service(?ConsentActivityFake $activity = null): ObservationReport
    {
        return new ObservationReport(
            $this->request,
            $activity ?? new ConsentActivityFake($this->consent),
            $this->observations,
            $this->reports,
            new FingerprintFake(),
            new ClientThrottle($this->throttle),
            $this->reporter,
            new ReportRefusalsFake(),
            $this->counter,
            new SightingStates()
        );
    }
}
