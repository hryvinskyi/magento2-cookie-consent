<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check;

use Hryvinskyi\CookieConsent\Model\Check\AddressParts;
use Hryvinskyi\CookieConsent\Model\Check\CheckOutcome;
use Hryvinskyi\CookieConsent\Model\Check\CheckPages;
use Hryvinskyi\CookieConsent\Model\Check\CheckRefusedException;
use Hryvinskyi\CookieConsent\Model\Check\CheckStatus;
use Hryvinskyi\CookieConsent\Model\Check\InspectCheck;
use Hryvinskyi\CookieConsent\Model\Check\LatestCheck;
use Hryvinskyi\CookieConsent\Model\Check\PageMarkup;
use Hryvinskyi\CookieConsent\Model\Check\Pages\HomePage;
use Hryvinskyi\CookieConsent\Model\Check\StartCheck;
use Hryvinskyi\CookieConsent\Model\Check\StopCheck;
use Hryvinskyi\CookieConsent\Model\Check\StorefrontFetcherInterface;
use Hryvinskyi\CookieConsent\Model\Config\TestModeSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\File\RuntimeFileAddress;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake\CheckRunFactoryFake;
use PHPUnit\Framework\TestCase;

/**
 * Start, inspect, status, stop and latest over the kit's fakes
 */
class CheckUseCasesTest extends TestCase
{
    /** @var CheckKit */
    private CheckKit $kit;

    /** @var bool */
    private bool $testMode = true;

    protected function setUp(): void
    {
        $this->kit = new CheckKit();
    }

    public function testStartAnswersTheTestWindowsAddressWithTheTokenInTheFragment(): void
    {
        $started = $this->start()->start(CheckKit::STORE_ID, 9);

        self::assertMatchesRegularExpression(
            '~^https://shop\.example/\?consent_test=1#hryvinskyi-consent-check=[A-Za-z0-9_-]{43}$~',
            $started['address']
        );
        $token = substr($started['address'], (int) strpos($started['address'], '=', 40) + 1);
        $run = $this->kit->runs->runs[$started['run']['run_id']];
        self::assertSame(hash('sha256', $token, true), $run->getTokenHash());
        self::assertSame(['/'], $run->getPages());
        self::assertSame('running', $started['run']['outcome']);
        self::assertSame('start', $started['run']['stage']);
        self::assertSame(9, $run->getAdminUserId());
    }

    public function testStartNamesAStoreViewSharingItsWebsitesAddressBeforeTheFragment(): void
    {
        $this->kit->storefront->sharing = [CheckKit::STORE_ID];

        $started = $this->start()->start(CheckKit::STORE_ID, 9);

        self::assertMatchesRegularExpression(
            '~^https://shop\.example/\?consent_test=1&___store=default#hryvinskyi-consent-check=[A-Za-z0-9_-]{43}$~',
            $started['address']
        );
    }

    public function testASecondStartForTheStoreStopsTheFirst(): void
    {
        $first = $this->start()->start(CheckKit::STORE_ID, 9);
        $this->start()->start(CheckKit::STORE_ID, 9);

        self::assertSame(
            CheckOutcome::Stopped,
            $this->kit->runs->runs[$first['run']['run_id']]->getStoredOutcome()
        );
    }

    public function testStartIsRefusedWhileTestModeIsOff(): void
    {
        $this->testMode = false;

        $this->expectExceptionObject(new CheckRefusedException(CheckRefusedException::TEST_MODE_OFF));

        $this->start()->start(CheckKit::STORE_ID, 9);
    }

    public function testStartIsRefusedForAnUnknownStore(): void
    {
        $this->expectExceptionObject(new CheckRefusedException(CheckRefusedException::UNKNOWN_STORE));

        $this->start()->start(5, 9);
    }

    public function testInspectKeepsWhatEachPageHoldsAndJudgesAnEndedRunAgain(): void
    {
        $run = $this->kit->run(['/', '/gear.html']);
        $this->kit->runs->runs[(int) $run->getId()]->finish([], $this->kit->clock->now()->getTimestamp());
        $fetcher = new class implements StorefrontFetcherInterface {
            /** @var list<string> */
            public array $asked = [];

            public function fetch(int $storeId, string $path): array
            {
                $this->asked[] = $path;

                return [
                    'reached' => true,
                    'reason' => '',
                    'status' => 200,
                    'redirect' => '',
                    'cookies' => [['name' => '_srv_id', 'http_only' => true]],
                    'body' => '<script type="text/plain" data-consent-category="marketing"></script>',
                ];
            }
        };

        $inspected = (new InspectCheck(
            $this->kit->runs,
            $this->kit->storefront,
            $fetcher,
            new PageMarkup(new RuntimeFileAddress()),
            $this->kit->verdicts
        ))->inspect((int) $run->getId());

        self::assertSame(['/', '/gear.html'], $fetcher->asked);
        self::assertSame(1, $inspected['pages'][0]['scripts']);
        self::assertFalse($inspected['pages'][0]['runtime']);
        $stored = $this->kit->runs->runs[(int) $run->getId()];
        self::assertCount(2, $stored->getServerPages());
        self::assertSame('failed', $stored->getResults()['before']['status']);
        self::assertSame(['_srv_id'], $stored->getResults()['before']['facts']['http_only']);
        self::assertSame('failed', $stored->getResults()['banner']['status']);
    }

    public function testAFinishedRunIsStaleOnceTheSettingsFingerprintChanged(): void
    {
        $run = $this->kit->run();
        $this->kit->runs->runs[(int) $run->getId()]->finish([], $this->kit->clock->now()->getTimestamp());
        $status = $this->statusCase();

        self::assertFalse($status->status((int) $run->getId())['stale']);

        $this->kit->fingerprint->fingerprint = 'settings-2';

        self::assertTrue($status->status((int) $run->getId())['stale']);
    }

    public function testARunningRunIsNeverStaleAndReadsAsTimedOutWhenItWaitedTooLong(): void
    {
        $run = $this->kit->run();
        $this->kit->fingerprint->fingerprint = 'settings-2';
        $this->kit->clock->now += 601;

        $status = $this->statusCase()->status((int) $run->getId());

        self::assertFalse($status['stale']);
        self::assertSame('timed_out', $status['outcome']);
        self::assertSame('2026-01-01T00:00:00Z', $status['created_at']);
        self::assertNull($status['finished_at']);
        self::assertSame('not_run', $status['results']['record']['status']);
    }

    public function testStatusOfAnUnknownRunIsRefused(): void
    {
        $this->expectExceptionObject(new CheckRefusedException(CheckRefusedException::UNKNOWN_RUN));

        $this->statusCase()->status(77);
    }

    public function testStopMarksTheRunStoppedWithTheResultsOfWhatItSaw(): void
    {
        $run = $this->kit->run();

        $status = (new StopCheck(
            $this->kit->runs,
            $this->kit->storefront,
            $this->kit->verdicts,
            $this->kit->view(),
            $this->kit->clock
        ))->stop((int) $run->getId());

        self::assertSame('stopped', $status['outcome']);
        self::assertCount(6, $this->kit->runs->runs[(int) $run->getId()]->getResults());
    }

    public function testLatestIsTheNewestFinishedRunOfTheStore(): void
    {
        $latest = new LatestCheck($this->kit->runs, $this->kit->storefront, $this->kit->view(), $this->kit->clock);

        self::assertNull($latest->latest(CheckKit::STORE_ID));

        $run = $this->kit->run();
        $this->kit->runs->runs[(int) $run->getId()]->finish([], $this->kit->clock->now()->getTimestamp());
        $this->kit->run();

        $again = new LatestCheck($this->kit->runs, $this->kit->storefront, $this->kit->view(), $this->kit->clock);
        $newest = $again->latest(CheckKit::STORE_ID);
        self::assertNotNull($newest);
        self::assertSame((int) $run->getId(), $newest['run_id']);
    }

    private function start(): StartCheck
    {
        $testMode = $this->testMode;

        return new StartCheck(
            $this->kit->storefront,
            new class ($testMode) implements TestModeSettingsInterface {
                public function __construct(private readonly bool $on)
                {
                }

                public function isOn(): bool
                {
                    return $this->on;
                }
            },
            new ConsentSettingsFake(),
            new CheckPages(
                $this->kit->storefront,
                $this->kit->reader,
                new AddressParts(),
                ['home' => new HomePage()]
            ),
            $this->kit->token,
            $this->kit->fingerprint,
            new CheckRunFactoryFake(),
            $this->kit->runs,
            $this->kit->view(),
            $this->kit->clock
        );
    }

    private function statusCase(): CheckStatus
    {
        return new CheckStatus($this->kit->runs, $this->kit->storefront, $this->kit->view(), $this->kit->clock);
    }
}
