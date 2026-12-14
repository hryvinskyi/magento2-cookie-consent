<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Model\Check\CheckOutcome;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake\RecordFake;
use PHPUnit\Framework\TestCase;

/**
 * The six checks judged from what a run saw
 *
 * @phpstan-import-type CheckServerPage from CheckRun
 */
class CheckVerdictsTest extends TestCase
{
    private const CONSENT_ID = '0b6f4e3c-8a7d-4f21-b6c9-1d2e3f4a5b6c';

    /** @var CheckKit */
    private CheckKit $kit;

    protected function setUp(): void
    {
        $this->kit = new CheckKit();
    }

    public function testABeforeLeakNamesTheNamesAndOnlyTheHostsNoRuleHoldsBack(): void
    {
        $result = $this->judge($this->runWith([
            $this->report('before', '/', [
                'cookies' => ['_track_id', '_stat_id', 'form_key', CheckKit::COOKIE . '_test'],
                'local' => ['tags_seen'],
                'session' => ['hryvinskyi-consent-check-run'],
                'scripts' => [
                    'https://tags.example.net/t.js',
                    'https://pixel.example.com/p.js?id=9',
                    'https://shop.example/static/app.js',
                ],
                'frames' => ['https://video.example.org/embed/1', 'https://maps.example.com/m'],
                'banner' => true,
            ]),
        ]))['before'];

        self::assertSame('failed', $result['status']);
        self::assertSame('blocking', $result['fix']);
        self::assertSame(['_track_id', '_stat_id', 'tags_seen'], $result['facts']['names']);
        self::assertSame(['_track_id'], $result['facts']['undeclared']);
        self::assertSame(['/'], $result['facts']['pages']);
        self::assertSame(['pixel.example.com', 'maps.example.com'], $result['facts']['hosts']);
    }

    public function testAStoreThatHoldsNothingBackNamesEveryThirdPartyHost(): void
    {
        $this->kit->gate->holdsBack = false;

        $result = $this->judge($this->runWith([
            $this->report('before', '/', ['cookies' => ['_track_id'], 'scripts' => ['https://tags.example.net/t.js']]),
        ]))['before'];

        self::assertSame(['tags.example.net'], $result['facts']['hosts']);
    }

    public function testANeverBlockPageNamesTheHostsLoadedOnIt(): void
    {
        $this->kit->gate->skipPaths = ['/checkout'];

        $result = $this->judge($this->runWith([
            $this->report('before', '/checkout/cart', [
                'cookies' => ['_track_id'],
                'scripts' => ['https://tags.example.net/t.js'],
            ]),
        ], ['/checkout/cart']))['before'];

        self::assertSame(['tags.example.net'], $result['facts']['hosts']);
    }

    public function testHttpOnlyCookiesComeFromTheServersOwnFetch(): void
    {
        $run = $this->runWith([$this->report('before', '/', ['banner' => true])]);
        $run->inspected([
            $this->served('/', [
                ['name' => '_srv_id', 'http_only' => true],
                ['name' => 'form_key', 'http_only' => false],
            ]),
        ]);

        $result = $this->judge($run)['before'];

        self::assertSame('failed', $result['status']);
        self::assertSame(['_srv_id'], $result['facts']['names']);
        self::assertSame(['_srv_id'], $result['facts']['http_only']);
        self::assertSame(['_srv_id'], $result['facts']['undeclared']);
    }

    public function testOnlyNecessaryNamesBeforeAChoicePass(): void
    {
        $result = $this->judge($this->runWith([
            $this->report(
                'before',
                '/',
                ['cookies' => ['form_key', CheckKit::COOKIE . '_test_mode'], 'banner' => true]
            ),
        ]))['before'];

        self::assertSame(['status' => 'passed', 'reason' => '', 'facts' => ['pages' => ['/']], 'fix' => ''], $result);
    }

    public function testNamesOfACategoryGrantedBeforeADecisionPassBeforeAChoiceAndFailAfterRejectAll(): void
    {
        $this->kit = new CheckKit(false, ['statistics']);

        $results = $this->judge($this->runWith([
            $this->report('before', '/', ['cookies' => ['_stat_id', 'form_key'], 'banner' => true]),
            $this->report('after_reject', '/', ['cookies' => ['_stat_id']]),
        ]));

        self::assertSame('passed', $results['before']['status']);
        self::assertSame(['failed', ['_stat_id']], [$results['reject']['status'], $results['reject']['facts']['names']]);
    }

    public function testANameOfAnotherCategoryStillFailsBeforeAChoiceWhenOneCategoryIsGranted(): void
    {
        $this->kit = new CheckKit(false, ['statistics']);

        $result = $this->judge($this->runWith([
            $this->report('before', '/', ['cookies' => ['_stat_id'], 'local' => ['tags_seen'], 'banner' => true]),
        ]))['before'];

        self::assertSame(['failed', ['tags_seen']], [$result['status'], $result['facts']['names']]);
    }

    public function testBeforeIsSkippedWhereTheModelGrantsBeforeADecision(): void
    {
        $results = $this->judge($this->runWith([
            $this->report('before', '/', ['cookies' => ['_track_id'], 'banner' => true]),
        ], ['/'], ConsentModel::OptOut));

        self::assertSame(['skipped', 'model_grants'], [$results['before']['status'], $results['before']['reason']]);
        self::assertSame('not_run', $results['reject']['status']);
    }

    public function testRejectIsSkippedWhereTheBannerOnlyInforms(): void
    {
        $results = $this->judge($this->runWith([], ['/'], ConsentModel::Notice));

        self::assertSame(['skipped', 'model_notice'], [$results['reject']['status'], $results['reject']['reason']]);
        self::assertSame(['skipped', 'model_grants'], [$results['before']['status'], $results['before']['reason']]);
    }

    public function testRejectNamesWhatIsStillSetAndWhere(): void
    {
        $result = $this->judge($this->runWith([
            $this->report('after_reject', '/', ['cookies' => ['form_key']]),
            $this->report('after_reject', '/gear.html', ['cookies' => ['_stat_id']]),
        ], ['/', '/gear.html']))['reject'];

        self::assertSame('failed', $result['status']);
        self::assertSame(['_stat_id'], $result['facts']['names']);
        self::assertSame(['/gear.html'], $result['facts']['where']);
        self::assertSame(['/', '/gear.html'], $result['facts']['pages']);
    }

    public function testAcceptWithNothingGatedSaysNothingWasHeldBack(): void
    {
        $result = $this->judge($this->runWith([$this->report('accept', '/', [])]))['accept'];

        self::assertSame('passed', $result['status']);
        self::assertSame(['scripts' => 0, 'embeds' => 0, 'held' => false], $result['facts']);
    }

    public function testAcceptCountsWhatStartedAndNamesWhatStayedHeldBack(): void
    {
        $result = $this->judge($this->runWith([$this->report('accept', '/', ['gated' => [
            'before' => ['scripts' => ['marketing' => 2, 'statistics' => 1], 'embeds' => ['marketing' => 1]],
            'after' => ['scripts' => ['statistics' => 1], 'embeds' => []],
        ]])]))['accept'];

        self::assertSame('failed', $result['status']);
        self::assertSame(
            ['scripts' => 2, 'embeds' => 1, 'held' => true, 'categories' => ['statistics']],
            $result['facts']
        );
    }

    public function testTheRecordOfTheLastDecisionPassesWhenItIsATestOfTheCurrentRevision(): void
    {
        $this->kit->records->records[self::CONSENT_ID] = new RecordFake(self::CONSENT_ID);

        $result = $this->judge($this->runWith([$this->decision()]))['record'];

        self::assertSame('passed', $result['status']);
        self::assertSame(
            [
                'consent_id' => self::CONSENT_ID,
                'receipt' => true,
                'revision' => 3,
                'store' => 'default',
                'test' => true,
            ],
            $result['facts']
        );
    }

    public function testARecordOfAnotherRevisionFails(): void
    {
        $this->kit->records->records[self::CONSENT_ID] = new RecordFake(self::CONSENT_ID, 1, 2);

        $result = $this->judge($this->runWith([$this->decision()]))['record'];

        self::assertSame('failed', $result['status']);
        self::assertSame(['revision'], $result['facts']['problems']);
        self::assertSame(3, $result['facts']['expected_revision']);
    }

    public function testARecordNotMarkedAsATestFails(): void
    {
        $this->kit->records->records[self::CONSENT_ID] = new RecordFake(self::CONSENT_ID, 1, 3, false);

        $result = $this->judge($this->runWith([$this->decision()]))['record'];

        self::assertSame(['not_test'], $result['facts']['problems']);
    }

    public function testNoRecordUnderTheReportedIdFails(): void
    {
        $result = $this->judge($this->runWith([$this->decision()]))['record'];

        self::assertSame('failed', $result['status']);
        self::assertSame(['missing'], $result['facts']['problems']);
    }

    public function testTheSignalCheckIsSkippedWhenTheStoreIgnoresTheSignal(): void
    {
        $results = $this->judge($this->runWith([], ['/'], ConsentModel::OptIn, false));

        self::assertSame(['skipped', 'signal_off'], [$results['gpc']['status'], $results['gpc']['reason']]);
    }

    public function testTheSignalPassesWhenTheNoticeReplacesTheBanner(): void
    {
        $results = $this->judge($this->runWith([$this->report('gpc', '/', [
            'consent' => ['id' => self::CONSENT_ID, 'method' => 'gpc', 'revision' => 3],
            'notice' => true,
        ])]));

        self::assertSame('passed', $results['gpc']['status']);
    }

    public function testTheBannerFailsOnAPageWhereTheServerFindsNoRuntime(): void
    {
        $run = $this->runWith([$this->report('before', '/', ['banner' => true])]);
        $page = $this->served('/sale.html', []);
        $page['runtime'] = false;
        $run->inspected([$this->served('/', []), $page]);

        $result = $this->judge($run)['banner'];

        self::assertSame('failed', $result['status']);
        self::assertSame(['/sale.html'], $result['facts']['missing']);
    }

    public function testChecksWithoutReportsAreNotRun(): void
    {
        $results = $this->judge($this->runWith([]));

        self::assertSame(
            ['not_run', 'not_run', 'not_run', 'not_run', 'not_run', 'not_run'],
            array_column($results, 'status')
        );
        self::assertSame(['banner', 'before', 'reject', 'accept', 'record', 'gpc'], array_keys($results));
    }

    /**
     * A running run of the kit's store with the reports taken
     *
     * @param list<array<string,mixed>> $reports
     * @param list<string> $pages
     * @param ConsentModel $model
     * @param bool $signal
     * @return CheckRun
     */
    private function runWith(
        array $reports,
        array $pages = ['/'],
        ConsentModel $model = ConsentModel::OptIn,
        bool $signal = true
    ): CheckRun {
        $read = [];
        foreach ($reports as $report) {
            $read[] = $this->kit->reader->read($report, [
                'cookies', 'local', 'session', 'scripts', 'frames', 'banner', 'notice', 'gated', 'consent', 'receipt',
            ]);
        }

        return new CheckRun(
            CheckKit::STORE_ID,
            9,
            'hash',
            'f',
            $model->value,
            $signal,
            $pages,
            $this->kit->clock->now()->getTimestamp(),
            CheckOutcome::Running,
            0,
            $read
        );
    }

    /**
     * A report body
     *
     * @param string $stage
     * @param string $page
     * @param array<string,mixed> $fields
     * @return array<string, mixed>
     */
    private function report(string $stage, string $page, array $fields): array
    {
        return ['stage' => $stage, 'page' => $page, ...$fields];
    }

    /**
     * The report of "Accept all" with its decision
     *
     * @return array<string, mixed>
     */
    private function decision(): array
    {
        return $this->report('accept', '/', [
            'consent' => ['id' => self::CONSENT_ID, 'method' => 'accept_all', 'revision' => 3],
            'receipt' => true,
        ]);
    }

    /**
     * A page the server reached, with the runtime and its settings on it
     *
     * @param string $page
     * @param list<array{name:string,http_only:bool}> $cookies
     * @return CheckServerPage
     */
    private function served(string $page, array $cookies): array
    {
        return [
            'page' => $page,
            'reached' => true,
            'reason' => '',
            'status' => 200,
            'redirect' => '',
            'runtime' => true,
            'settings' => true,
            'cookies' => $cookies,
            'scripts' => 0,
            'embeds' => 0,
        ];
    }

    /**
     * Every check's result
     *
     * @param CheckRun $run
     * @return array<string, array{status: string, reason: string, facts: array<string, mixed>, fix: string}>
     */
    private function judge(CheckRun $run): array
    {
        return $this->kit->verdicts->judge($run);
    }
}
