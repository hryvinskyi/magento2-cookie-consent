<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting;

use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\SightingPageInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Observation\NameRules;
use Hryvinskyi\CookieConsent\Model\Observation\SightingCounter;
use Hryvinskyi\CookieConsent\Model\Statistics\SampleWeight;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report\Fake\BrowserReportSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Sighting\Fake\SightingCountsFake;
use PHPUnit\Framework\TestCase;

/**
 * What one browser report adds to the counters: the names by day, store view and state, the page, the session — each
 * by the weight the sample gives when the report arrives — and nothing at all for a test request
 */
class SightingCounterTest extends TestCase
{
    private const STORE = 3;

    /** 2026-11-15 13:00 UTC */
    private const NOW = 1794747600;

    private const TODAY = '2026-11-15';

    /**
     * @var SightingCountsFake
     */
    private SightingCountsFake $counts;

    /**
     * @var ConsentActivityFake
     */
    private ConsentActivityFake $activity;

    /**
     * @var BrowserReportSettingsFake
     */
    private BrowserReportSettingsFake $settings;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->counts = new SightingCountsFake();
        $this->activity = new ConsentActivityFake();
        $this->settings = new BrowserReportSettingsFake(6, 120, 0.1);
        $this->logger = new LoggerFake();
    }

    public function testTheNamesAreCountedOnTodayForTheStoreAndStateByTheSamplesWeight(): void
    {
        $this->counter()->count(
            self::STORE,
            ['_track_id', '_track_ses'],
            StorageKind::Cookie,
            '/bags.html',
            ObservationState::Before,
            false
        );

        self::assertSame(
            [[
                'call' => 'days',
                'kind' => StorageKind::Cookie,
                'names' => ['_track_id', '_track_ses'],
                'day' => self::TODAY,
                'storeId' => self::STORE,
                'state' => ObservationState::Before,
                'weight' => 10,
            ]],
            $this->counts->of('days')
        );
    }

    public function testThePageIsCountedForTheNamesWithTheMostPagesANameKeeps(): void
    {
        $this->counter()->count(
            self::STORE,
            ['_track_id'],
            StorageKind::Cookie,
            '/bags.html',
            ObservationState::Refused,
            false
        );

        self::assertSame(
            [[
                'call' => 'pages',
                'kind' => StorageKind::Cookie,
                'names' => ['_track_id'],
                'path' => '/bags.html',
                'day' => self::TODAY,
                'weight' => 10,
                'maxPages' => 10,
            ]],
            $this->counts->of('pages')
        );
        self::assertSame(10, SightingPageInterface::MAX_PAGES);
    }

    public function testAPathThatIsNotAPathnameCountsNoPageButStillCountsTheNames(): void
    {
        foreach (['/checkout?token=secret', '', 'https://example.com/', '/a#b'] as $path) {
            $this->counter()->count(
                self::STORE,
                ['_track_id'],
                StorageKind::Cookie,
                $path,
                ObservationState::Before,
                false
            );
        }

        self::assertSame([], $this->counts->of('pages'));
        self::assertCount(4, $this->counts->of('days'));
    }

    public function testTheFirstReportOfASessionCountsTheSessionByTheSamplesWeight(): void
    {
        $this->settings->sample = 0.25;

        $this->counter()->count(self::STORE, ['_track_id'], StorageKind::Cookie, '/', ObservationState::Allowed, true);

        self::assertSame(
            [['call' => 'report', 'day' => self::TODAY, 'storeId' => self::STORE, 'weight' => 4]],
            $this->counts->of('report')
        );
        self::assertSame(4, $this->counts->of('days')[0]['weight'] ?? null);
    }

    public function testALaterReportOfTheSessionDoesNotCountTheSessionAgain(): void
    {
        $this->counter()->count(self::STORE, ['_track_id'], StorageKind::Cookie, '/', ObservationState::Allowed, false);

        self::assertSame([], $this->counts->of('report'));
    }

    public function testAFirstReportWithoutNamesStillCountsTheSessionAndNothingElse(): void
    {
        $this->counter()->count(self::STORE, [], StorageKind::Cookie, '/', ObservationState::Unknown, true);

        self::assertSame(['report'], array_column($this->counts->calls, 'call'));
    }

    public function testAReportWithoutAStateCountsItsNamesUnderTheUnknownState(): void
    {
        $this->counter()->count(
            self::STORE,
            ['_track_id'],
            StorageKind::LocalStorage,
            '/',
            ObservationState::Unknown,
            false
        );

        self::assertSame(ObservationState::Unknown, $this->counts->of('days')[0]['state'] ?? null);
        self::assertSame(StorageKind::LocalStorage, $this->counts->of('days')[0]['kind'] ?? null);
    }

    public function testOnlyTheFirstFiftyNamesAreCountedAndEachOnce(): void
    {
        $names = ['_track_id', '_track_id'];
        foreach (range(1, 60) as $number) {
            $names[] = 'name_' . $number;
        }

        $this->counter()->count(self::STORE, $names, StorageKind::Cookie, '/', ObservationState::Before, false);

        $counted = $this->counts->of('days')[0]['names'] ?? [];
        self::assertIsArray($counted);
        self::assertCount(49, $counted);
        self::assertSame(['_track_id', 'name_1'], array_slice($counted, 0, 2));
        self::assertSame('name_48', $counted[48] ?? null);
    }

    public function testAReportFromATestRequestCountsNothing(): void
    {
        $this->activity->testMode = true;
        $this->activity->testRequest = true;

        $this->counter()->count(self::STORE, ['_track_id'], StorageKind::Cookie, '/', ObservationState::Refused, true);

        self::assertSame([], $this->counts->calls);
    }

    public function testAFailureIsLoggedWithoutItsMessageAndNeverThrown(): void
    {
        $this->counts->failure = new \RuntimeException('_secret_name could not be written');

        $this->counter()->count(
            self::STORE,
            ['_secret_name'],
            StorageKind::Cookie,
            '/',
            ObservationState::Before,
            true
        );

        self::assertCount(1, $this->logger->records);
        $record = $this->logger->records[0];
        self::assertSame(\RuntimeException::class, $record['context']['exception_class'] ?? null);
        self::assertStringNotContainsString('_secret_name', $record['message'] . json_encode($record['context']));
    }

    private function counter(): SightingCounter
    {
        return new SightingCounter(
            $this->activity,
            $this->settings,
            new SampleWeight(),
            new NameRules(new TrackerPatternFactoryFake(), new RulePatternFactoryFake()),
            $this->counts,
            new ClockFake(self::NOW),
            $this->logger
        );
    }
}
