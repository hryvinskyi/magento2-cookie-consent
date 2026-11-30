<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation;

use Hryvinskyi\CookieConsent\Api\Data\Evidence;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnStorageNames;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNames;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieNameGrammar;
use Hryvinskyi\CookieConsent\Model\Observation\CapRules;
use Hryvinskyi\CookieConsent\Model\Tracker\DeclaredMatcher;
use Hryvinskyi\CookieConsent\Model\Observation\KnownNames;
use Hryvinskyi\CookieConsent\Model\Observation\NameRules;
use Hryvinskyi\CookieConsent\Model\Observation\ObservationReporter;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerPattern;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentCacheFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\DeclaredTrackerFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerMatcherFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\DeclaredTrackersFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ObservationSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ObservationTableFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\UndeclarableNamesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The reporter's rules one by one, against an in-memory table, cache and clock
 *
 * Each call of reporter() is a new request: nothing is kept in memory between two, only the cache and the table.
 */
class ObservationReporterTest extends TestCase
{
    private const TODAY = '2026-11-13';
    private const STORE = 1;

    /**
     * @var ObservationTableFake
     */
    private ObservationTableFake $table;
    /**
     * @var ConsentCacheFake
     */
    private ConsentCacheFake $cache;
    /**
     * @var ClockFake
     */
    private ClockFake $clock;
    /**
     * @var ObservationSettingsFake
     */
    private ObservationSettingsFake $settings;
    /**
     * @var UndeclarableNamesFake
     */
    private UndeclarableNamesFake $undeclarable;
    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;
    /**
     * @var DeclaredTrackersFake
     */
    private DeclaredTrackersFake $declared;
    /**
     * The configuration the consent cookie's name is read from
     *
     * @var array<string, mixed>
     */
    private array $config = [];

    protected function setUp(): void
    {
        $this->table = new ObservationTableFake();
        $this->cache = new ConsentCacheFake();
        $this->clock = new ClockFake(1794571200);
        $this->settings = new ObservationSettingsFake();
        $this->undeclarable = new UndeclarableNamesFake();
        $this->logger = new LoggerFake();
        $this->declared = new DeclaredTrackersFake();
    }

    public function testAnUndeclarableNameIsNotStoredAndTheDroppedAreCountedInOneWrite(): void
    {
        $this->reporter()->report(
            self::STORE,
            ['my name', '_ok', '_ga*', str_repeat('a', 129), 'café'],
            StorageKind::Cookie,
            Evidence::Browser
        );

        self::assertSame(['_ok'], $this->names());
        self::assertSame([4], $this->undeclarable->additions);
    }

    public function testACallWithoutAnUndeclarableNameWritesNoCount(): void
    {
        $this->reporter()->report(self::STORE, ['_ok'], StorageKind::Cookie, Evidence::Browser);

        self::assertSame([], $this->undeclarable->additions);
    }

    public function testANameADeclaredTrackerMatchesIsNotStored(): void
    {
        $this->declare('_ga*', StorageKind::Cookie);

        $this->reporter()->report(self::STORE, ['_ga_ABC', '_other'], StorageKind::Cookie, Evidence::Server);

        self::assertSame(['_other'], $this->names());
    }

    public function testATrackerOfAnotherStorageKindDoesNotMatch(): void
    {
        $this->declare('_ga', StorageKind::LocalStorage);

        $this->reporter()->report(self::STORE, ['_ga'], StorageKind::Cookie, Evidence::Browser);

        self::assertSame(['_ga'], $this->names());
    }

    public function testAMatchedNameLosesItsWaitingRowButAnIgnoredOneStays(): void
    {
        $this->table->seed(StorageKind::Cookie, '_now_declared');
        $this->table->seed(StorageKind::Cookie, '_ignored', ['status' => ObservationStatus::Ignored->value]);
        $this->declare('_now_declared', StorageKind::Cookie);
        $this->declare('_ignored', StorageKind::Cookie);

        $this->reporter()->report(self::STORE, ['_now_declared', '_ignored'], StorageKind::Cookie, Evidence::Browser);

        self::assertSame(['_ignored'], $this->names());
    }

    public function testNoNameTheModuleItselfWritesIsStoredThoughNoTrackerIsDeclared(): void
    {
        /** @var array<string, list<string>> $byKind */
        $byKind = [];
        foreach (Vectors::records(Vectors::load('own-names'), 'names') as $record) {
            $byKind[Vectors::string($record, 'storage')][] = Vectors::string($record, 'name');
        }
        self::assertNotSame([], $byKind);

        foreach ($byKind as $kind => $names) {
            $this->reporter()->report(self::STORE, [...$names, '_other'], StorageKind::from($kind), Evidence::Browser);
        }

        self::assertSame(array_fill(0, count($byKind), '_other'), $this->names());
    }

    public function testAnOwnNameLosesTheWaitingRowAnEarlierReportLeft(): void
    {
        $this->table->seed(StorageKind::SessionStorage, 'hryvinskyi_cookie_consent_rule_hits');

        $this->reporter()->report(
            self::STORE,
            ['hryvinskyi_cookie_consent_rule_hits'],
            StorageKind::SessionStorage,
            Evidence::Browser
        );

        self::assertSame([], $this->names());
    }

    public function testTheOwnCookiesFollowTheConfiguredConsentCookieName(): void
    {
        $this->config = [ConsentCookieNames::XML_PATH_COOKIE_NAME => 'shop_consent'];

        $this->reporter()->report(
            self::STORE,
            ['shop_consent', 'shop_consent_test', 'shop_consent_test_mode', 'hryvinskyi_cookie_consent'],
            StorageKind::Cookie,
            Evidence::Browser
        );

        self::assertSame(['hryvinskyi_cookie_consent'], $this->names());
    }

    public function testANewNameIsStoredWaitingWithTheCallsEvidencePathAndInitiator(): void
    {
        $this->reporter()->report(
            self::STORE,
            ['_new'],
            StorageKind::LocalStorage,
            Evidence::Server,
            '/women.html',
            'CDN.Example.com'
        );

        $row = $this->table->row(StorageKind::LocalStorage, '_new');
        self::assertNotNull($row);
        self::assertSame(ObservationStatus::Waiting->value, $row['status']);
        self::assertSame(Evidence::Server->value, $row['evidence']);
        self::assertSame(1, $row['days_seen']);
        self::assertSame(self::TODAY, $row['first_seen_on']);
        self::assertSame(self::TODAY, $row['last_seen_on']);
        self::assertSame('/women.html', $row['path']);
        self::assertSame('cdn.example.com', $row['initiator']);
    }

    public function testAPathWithAQueryAndAnInitiatorThatIsNoHostAreStoredEmpty(): void
    {
        $this->reporter()->report(
            self::STORE,
            ['_new'],
            StorageKind::Cookie,
            Evidence::Browser,
            '/checkout?email=someone@shop.example',
            '*.example.com'
        );

        $row = $this->table->row(StorageKind::Cookie, '_new');
        self::assertNotNull($row);
        self::assertSame('', $row['path']);
        self::assertSame('', $row['initiator']);
    }

    public function testTheSameNameTwiceOnOneDayIsOneInsertAndThenNoQueryAndNoWrite(): void
    {
        $this->reporter()->report(self::STORE, ['_twice'], StorageKind::Cookie, Evidence::Browser);
        self::assertSame(1, $this->table->writes);

        $queries = $this->table->queries;
        $writes = $this->table->writes;
        $cacheWrites = $this->cache->saves;
        $this->reporter()->report(self::STORE, ['_twice'], StorageKind::Cookie, Evidence::Browser);

        self::assertSame($queries, $this->table->queries, 'A name counted today costs no query.');
        self::assertSame($writes, $this->table->writes);
        self::assertSame($cacheWrites, $this->cache->saves, 'Nothing changed, so nothing is kept again.');
        self::assertSame([], $this->undeclarable->additions);
        self::assertSame(1, $this->table->row(StorageKind::Cookie, '_twice')['days_seen'] ?? null);
    }

    public function testOnTheNextDayAKnownNameIsUpdatedOnceAndThenLeftAlone(): void
    {
        $this->reporter()->report(self::STORE, ['_daily'], StorageKind::Cookie, Evidence::Browser);
        $this->clock->nextDay();

        $writes = $this->table->writes;
        $this->reporter()->report(self::STORE, ['_daily'], StorageKind::Cookie, Evidence::Browser);
        self::assertSame($writes + 1, $this->table->writes);

        $writes = $this->table->writes;
        $this->reporter()->report(self::STORE, ['_daily'], StorageKind::Cookie, Evidence::Browser);
        self::assertSame($writes, $this->table->writes, 'A day is counted once.');

        $row = $this->table->row(StorageKind::Cookie, '_daily');
        self::assertNotNull($row);
        self::assertSame(2, $row['days_seen']);
        self::assertSame(self::TODAY, $row['first_seen_on']);
        self::assertSame('2026-11-14', $row['last_seen_on']);
    }

    public function testEvidenceRisesFromBrowserToServerAndNeverFalls(): void
    {
        $this->reporter()->report(self::STORE, ['_seen'], StorageKind::Cookie, Evidence::Browser);

        $writes = $this->table->writes;
        $this->reporter()->report(self::STORE, ['_seen'], StorageKind::Cookie, Evidence::Server);
        self::assertSame($writes + 1, $this->table->writes, 'Rising evidence is a change, even on the same day.');
        self::assertSame(Evidence::Server->value, $this->table->row(StorageKind::Cookie, '_seen')['evidence'] ?? null);

        $writes = $this->table->writes;
        $this->reporter()->report(self::STORE, ['_seen'], StorageKind::Cookie, Evidence::Browser);
        self::assertSame($writes, $this->table->writes);

        $this->clock->nextDay();
        $this->reporter()->report(self::STORE, ['_seen'], StorageKind::Cookie, Evidence::Browser);
        $row = $this->table->row(StorageKind::Cookie, '_seen');
        self::assertNotNull($row);
        self::assertSame(Evidence::Server->value, $row['evidence']);
        self::assertSame(2, $row['days_seen'], 'The rise counted no day; the next day did.');
    }

    public function testAnIgnoredNameStaysIgnoredAndItsSightingsStillCount(): void
    {
        $this->table->seed(StorageKind::Cookie, '_ignored', [
            'status' => ObservationStatus::Ignored->value,
            'last_seen_on' => '2026-11-12',
        ]);

        $this->reporter()->report(self::STORE, ['_ignored'], StorageKind::Cookie, Evidence::Server);

        $row = $this->table->row(StorageKind::Cookie, '_ignored');
        self::assertNotNull($row);
        self::assertSame(ObservationStatus::Ignored->value, $row['status']);
        self::assertSame(2, $row['days_seen']);
        self::assertSame(Evidence::Server->value, $row['evidence']);
    }

    public function testTheFirstPathAndInitiatorSeenStay(): void
    {
        $this->reporter()->report(
            self::STORE,
            ['_first'],
            StorageKind::Cookie,
            Evidence::Browser,
            '/first',
            'a.example'
        );
        $this->clock->nextDay();
        $this->reporter()->report(
            self::STORE,
            ['_first'],
            StorageKind::Cookie,
            Evidence::Server,
            '/second',
            'b.example'
        );

        $row = $this->table->row(StorageKind::Cookie, '_first');
        self::assertNotNull($row);
        self::assertSame('/first', $row['path']);
        self::assertSame('a.example', $row['initiator']);
    }

    public function testOnlyTheFirstFiftyNamesOfACallAreLookedAt(): void
    {
        $names = [];
        for ($index = 0; $index <= ObservationReporter::MAX_NAMES; $index++) {
            $names[] = '_name_' . $index;
        }

        $this->reporter()->report(self::STORE, $names, StorageKind::Cookie, Evidence::Browser);

        self::assertCount(50, $this->names());
        self::assertNull($this->table->row(StorageKind::Cookie, '_name_50'), 'The 51st name is not looked at.');
    }

    public function testAThrowingTableDoesNotThrowAndTheLogQuotesNoName(): void
    {
        $this->table->failing = true;

        $this->reporter()->report(
            self::STORE,
            ['_secret_name'],
            StorageKind::Cookie,
            Evidence::Server,
            '/p',
            'h.example'
        );

        self::assertCount(1, $this->logger->records);
        $logged = json_encode($this->logger->records, JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('_secret_name', $logged);
        self::assertSame(\RuntimeException::class, $this->logger->records[0]['context']['exception_class'] ?? null);
    }

    public function testWithTheSettingOffNothingIsReadOrWritten(): void
    {
        $this->settings->enabled = false;

        $this->reporter()->report(self::STORE, ['_off', 'bad name'], StorageKind::Cookie, Evidence::Server);

        self::assertSame(0, $this->table->queries);
        self::assertSame(0, $this->cache->loads);
        self::assertSame([], $this->undeclarable->additions);
    }

    public function testTheSettingIsAskedForTheReportsStoreAndOffThereNothingIsReadOrWritten(): void
    {
        $this->settings->offForStores = [self::STORE + 1];

        $this->reporter()->report(self::STORE + 1, ['_elsewhere'], StorageKind::Cookie, Evidence::Server);
        self::assertSame(0, $this->table->queries);
        self::assertSame([self::STORE + 1], $this->settings->askedStores);

        $this->reporter()->report(self::STORE, ['_here'], StorageKind::Cookie, Evidence::Server);
        self::assertSame(['_here'], $this->names());
    }

    public function testInsideTheCallersTransactionNothingIsReadOrWritten(): void
    {
        $this->table->callerTransaction = true;

        $this->reporter()->report(self::STORE, ['_inside', 'bad name'], StorageKind::Cookie, Evidence::Server);

        self::assertSame(0, $this->table->queries);
        self::assertSame([], $this->undeclarable->additions);
    }

    public function testAtTheCapANewServerNameEvictsTheLeastSeenBrowserRow(): void
    {
        $this->settings->cap = 3;
        $this->table->seed(StorageKind::Cookie, '_b_old', ['days_seen' => 4]);
        $this->table->seed(StorageKind::Cookie, '_b_least', ['days_seen' => 2, 'last_seen_on' => '2026-11-10']);
        $this->table->seed(StorageKind::Cookie, '_b_least_newer', ['days_seen' => 2, 'last_seen_on' => '2026-11-12']);

        $this->reporter()->report(self::STORE, ['_server_new'], StorageKind::Cookie, Evidence::Server);

        self::assertSame(['_b_old', '_b_least_newer', '_server_new'], $this->names());
    }

    /**
     * The waiting rows of a full inbox as [name, evidence, days seen, last seen], stored in this order; the new
     * name's evidence; the row that makes room for it, or null when the new name is dropped
     *
     * @return array<string, array{list<array{string, Evidence, int, string}>, Evidence, string|null}>
     */
    public static function capTable(): array
    {
        $browser = Evidence::Browser;
        $server = Evidence::Server;

        return [
            'browser name, a one-day browser row' => [
                [['_b', $browser, 1, '2026-11-10']],
                $browser,
                '_b',
            ],
            'browser name, of one-day browser rows the one last seen longest ago' => [
                [['_b_recent', $browser, 1, '2026-11-12'], ['_b_old', $browser, 1, '2026-11-05']],
                $browser,
                '_b_old',
            ],
            'browser name, one-day browser rows last seen on one day: the lowest id' => [
                [['_b_first', $browser, 1, '2026-11-05'], ['_b_second', $browser, 1, '2026-11-05']],
                $browser,
                '_b_first',
            ],
            'browser name, an older two-day browser row stays, the one-day row goes' => [
                [['_b_two', $browser, 2, '2026-11-01'], ['_b_one', $browser, 1, '2026-11-12']],
                $browser,
                '_b_one',
            ],
            'browser name, only browser rows of two days or more' => [
                [['_b_two', $browser, 2, '2026-11-01'], ['_b_five', $browser, 5, '2026-11-01']],
                $browser,
                null,
            ],
            'browser name, only a one-day server row' => [
                [['_s', $server, 1, '2026-11-01']],
                $browser,
                null,
            ],
            'browser name, an older one-day server row stays, the browser row goes' => [
                [['_s_old', $server, 1, '2026-11-01'], ['_b', $browser, 1, '2026-11-12']],
                $browser,
                '_b',
            ],
            'server name, the least-seen browser row whatever its days' => [
                [['_b_three', $browser, 3, '2026-11-01'], ['_b_two', $browser, 2, '2026-11-12']],
                $server,
                '_b_two',
            ],
            'server name, browser rows of equal days: the one last seen longest ago' => [
                [['_b_late', $browser, 2, '2026-11-12'], ['_b_early', $browser, 2, '2026-11-03']],
                $server,
                '_b_early',
            ],
            'server name, browser rows of equal days and last day: the lowest id' => [
                [['_b_a', $browser, 2, '2026-11-03'], ['_b_b', $browser, 2, '2026-11-03']],
                $server,
                '_b_a',
            ],
            'server name, any browser row goes before an older one-day server row' => [
                [['_s_old', $server, 1, '2026-11-01'], ['_b', $browser, 9, '2026-11-12']],
                $server,
                '_b',
            ],
            'server name, no browser row: the one-day server row last seen longest ago' => [
                [['_s_recent', $server, 1, '2026-11-12'], ['_s_old', $server, 1, '2026-11-02']],
                $server,
                '_s_old',
            ],
            'server name, no browser row, an older two-day server row stays' => [
                [['_s_two', $server, 2, '2026-11-01'], ['_s_one', $server, 1, '2026-11-11']],
                $server,
                '_s_one',
            ],
            'server name, only server rows of two days or more' => [
                [['_s_two', $server, 2, '2026-11-01']],
                $server,
                null,
            ],
        ];
    }

    /**
     * @param list<array{string, Evidence, int, string}> $waiting
     * @param Evidence $evidence
     * @param string|null $evicted
     */
    #[DataProvider('capTable')]
    public function testAtTheCapTheNewNameTakesThePlaceTheTableGivesIt(
        array $waiting,
        Evidence $evidence,
        ?string $evicted
    ): void {
        $this->settings->cap = count($waiting);
        $names = [];
        foreach ($waiting as [$name, $rowEvidence, $days, $lastSeen]) {
            $this->table->seed(StorageKind::Cookie, $name, [
                'evidence' => $rowEvidence->value,
                'days_seen' => $days,
                'last_seen_on' => $lastSeen,
            ]);
            $names[] = $name;
        }

        $this->reporter()->report(self::STORE, ['_new'], StorageKind::Cookie, $evidence);

        $expected = $evicted === null
            ? $names
            : [...array_values(array_diff($names, [$evicted])), '_new'];
        self::assertSame($expected, $this->names());
    }

    public function testABrowserFloodAtTheCapKeepsRotatingAndLeavesTheTwoDayAndServerRows(): void
    {
        $this->settings->cap = 3;
        $this->table->seed(StorageKind::Cookie, '_b_two_days', ['days_seen' => 2, 'last_seen_on' => '2026-10-20']);
        $this->table->seed(StorageKind::Cookie, '_s_one', ['evidence' => Evidence::Server->value]);
        $this->table->seed(StorageKind::Cookie, '_b_one', ['last_seen_on' => '2026-11-10']);

        $this->reporter()->report(self::STORE, ['_flood_1'], StorageKind::Cookie, Evidence::Browser);
        self::assertSame(['_b_two_days', '_s_one', '_flood_1'], $this->names());

        $this->reporter()->report(
            self::STORE,
            ['_flood_2', '_flood_3', '_flood_4', '_flood_5'],
            StorageKind::Cookie,
            Evidence::Browser
        );

        self::assertSame(['_b_two_days', '_s_one', '_flood_5'], $this->names());
    }

    public function testDeclaredAndIgnoredRowsNeitherCountNorAreEvicted(): void
    {
        $this->settings->cap = 1;
        $this->table->seed(StorageKind::Cookie, '_ignored', ['status' => ObservationStatus::Ignored->value]);
        $this->table->seed(StorageKind::Cookie, '_declared', ['status' => ObservationStatus::Declared->value]);

        $this->reporter()->report(self::STORE, ['_first_waiting'], StorageKind::Cookie, Evidence::Browser);
        $this->reporter()->report(self::STORE, ['_server_new'], StorageKind::Cookie, Evidence::Server);

        self::assertSame(['_ignored', '_declared', '_server_new'], $this->names());
    }

    public function testANameAnotherRequestStoredFirstIsTreatedAsKnown(): void
    {
        $this->reporter()->report(self::STORE, ['_warm'], StorageKind::Cookie, Evidence::Browser);
        $this->table->seed(StorageKind::Cookie, '_raced', ['last_seen_on' => self::TODAY]);

        $this->reporter()->report(self::STORE, ['_raced'], StorageKind::Cookie, Evidence::Server);

        self::assertCount(1, array_filter(
            $this->table->rows,
            static fn (array $row): bool => $row['name'] === '_raced'
        ));
        self::assertSame(Evidence::Server->value, $this->table->row(StorageKind::Cookie, '_raced')['evidence'] ?? null);

        $queries = $this->table->queries;
        $this->reporter()->report(self::STORE, ['_raced'], StorageKind::Cookie, Evidence::Server);
        self::assertSame($queries, $this->table->queries, 'Once read, the raced name is known.');
    }

    public function testAKnownNameWhoseRowWasDeletedIsStoredAgainTheNextDay(): void
    {
        $this->reporter()->report(self::STORE, ['_pruned'], StorageKind::Cookie, Evidence::Browser);
        $row = $this->table->row(StorageKind::Cookie, '_pruned');
        self::assertNotNull($row);
        unset($this->table->rows[$row['observation_id']]);

        $this->clock->nextDay();
        $this->reporter()->report(self::STORE, ['_pruned'], StorageKind::Cookie, Evidence::Browser);

        self::assertSame('2026-11-14', $this->table->row(StorageKind::Cookie, '_pruned')['first_seen_on'] ?? null);
    }

    public function testNamesThatDifferOnlyInCaseAreTwoNames(): void
    {
        $this->reporter()->report(self::STORE, ['_case', '_CASE', '_case'], StorageKind::Cookie, Evidence::Browser);

        self::assertSame(['_case', '_CASE'], $this->names());
    }

    public function testANameOfDigitsStaysAName(): void
    {
        $this->reporter()->report(self::STORE, ['123'], StorageKind::Cookie, Evidence::Browser);
        $queries = $this->table->queries;

        $this->reporter()->report(self::STORE, ['123'], StorageKind::Cookie, Evidence::Browser);

        self::assertSame(['123'], $this->names());
        self::assertSame($queries, $this->table->queries);
    }

    /**
     * A reporter as a new request builds it: nothing in memory, the shared cache and table behind it
     */
    private function reporter(): ObservationReporter
    {
        return new ObservationReporter(
            $this->settings,
            new NameRules(new TrackerPatternFactoryFake(), new RulePatternFactoryFake()),
            new CapRules(),
            new DeclaredMatcher(
                $this->declared,
                new TrackerPatternFactoryFake(),
                new DeclaredTrackerFactoryFake(),
                new TrackerMatcherFactoryFake(),
                $this->cache
            ),
            new OwnStorageNames(new ConsentCookieNames(new ScopeConfigFake($this->config), new CookieNameGrammar())),
            new KnownNames($this->table, $this->cache),
            $this->table,
            $this->table,
            $this->undeclarable,
            $this->clock,
            $this->logger
        );
    }

    private function declare(string $pattern, StorageKind $kind): void
    {
        $this->declared->declared[] = (new DeclaredTrackerFactoryFake())->create(
            new TrackerPattern($pattern),
            $kind,
            'statistics'
        );
    }

    /**
     * The names the table holds, in the order they were stored
     *
     * @return list<string>
     */
    private function names(): array
    {
        return array_values(array_map(static fn (array $row): string => $row['name'], $this->table->rows));
    }
}
