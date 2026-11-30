<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check;

use Hryvinskyi\CookieConsent\Model\Check\CheckOutcome;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;
use Hryvinskyi\CookieConsent\Model\Check\CheckRunStore;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake\CheckRunFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Check\Fake\CheckRunRowsFake;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

/**
 * Runs to rows and back: what a run saw survives the round trip, changes run under the row's lock, a change that
 * throws leaves the row, and a row edited by hand is read through the same caps as a report
 */
class CheckRunStoreTest extends TestCase
{
    /** @var CheckKit */
    private CheckKit $kit;

    /** @var CheckRunRowsFake */
    private CheckRunRowsFake $rows;

    /** @var CheckRunStore */
    private CheckRunStore $store;

    protected function setUp(): void
    {
        $this->kit = new CheckKit();
        $this->rows = new CheckRunRowsFake();
        $this->store = new CheckRunStore(
            $this->rows,
            new CheckRunFactoryFake(),
            $this->kit->reader,
            $this->kit->plan,
            new Json()
        );
    }

    public function testARunSurvivesTheRoundTrip(): void
    {
        $run = $this->store->add(new CheckRun(1, 9, 'hash', 'print', 'opt_in', true, ['/'], 100), 100);
        $this->store->update((int) $run->getId(), function (CheckRun $run): void {
            $run->receive('start', $this->kit->reader->read(['stage' => 'start', 'page' => '/'], []), 110);
            $run->advance();
            $run->addPage('/gear.html');
            $run->finish(['banner' => $this->kit->verdicts->judge($run)['banner']], 120);
        });

        $read = $this->store->find((int) $run->getId());

        self::assertNotNull($read);
        self::assertSame(CheckOutcome::Finished, $read->getStoredOutcome());
        self::assertSame(['/', '/gear.html'], $read->getPages());
        self::assertSame(1, $read->getPosition());
        self::assertSame('start', $read->getReports()[0]['stage']);
        self::assertSame(110, $read->getReportedAt());
        self::assertSame(120, $read->getFinishedAt());
        self::assertSame('not_run', $read->getResults()['banner']['status']);
        self::assertSame('inventory', $this->rows->rows[(int) $run->getId()]['stage']);
        self::assertTrue($read->respectsSignal());
    }

    public function testAddingARunStopsTheStoresRunningOne(): void
    {
        $first = $this->store->add(new CheckRun(1, 9, 'a', 'p', 'opt_in', true, ['/'], 100), 100);
        $this->store->add(new CheckRun(1, 9, 'b', 'p', 'opt_in', true, ['/'], 200), 200);

        self::assertSame('stopped', $this->rows->rows[(int) $first->getId()]['status']);
    }

    public function testAChangeRunsUnderTheRowsLockAndOneThatThrowsLeavesTheRow(): void
    {
        $run = $this->store->add(new CheckRun(1, 9, 'hash', 'p', 'opt_in', true, ['/'], 100), 100);
        $before = $this->rows->rows;

        try {
            $this->store->updateByToken('hash', static function (CheckRun $run): void {
                $run->advance();
                self::refuse();
            });
        } catch (\RuntimeException) {
        }

        self::assertSame($before, $this->rows->rows);
        self::assertSame([true], $this->rows->locks);
        self::assertNull($this->store->update(99, static function (CheckRun $run): void {
        }));
    }

    public function testARowEditedByHandIsReadThroughTheReportsCaps(): void
    {
        $run = $this->store->add(new CheckRun(1, 9, 'hash', 'p', 'opt_in', true, ['/'], 100), 100);
        $this->rows->rows[(int) $run->getId()]['observations'] = (string) json_encode([
            'model' => 'opt_in',
            'signal' => true,
            'position' => 3,
            'pages' => ['/', '//evil.example/', '/a', '/b', '/c'],
            'reports' => [['stage' => 'before', 'page' => '/', 'cookies' => ['_id=secret', '_ok']]],
            'server' => [['page' => '/', 'reached' => true, 'cookies' => [['name' => '_srv', 'http_only' => 1]]]],
        ]);

        $read = $this->store->find((int) $run->getId());

        self::assertNotNull($read);
        self::assertSame(['/', '/a', '/b'], $read->getPages());
        self::assertSame(['_ok'], $read->getReports()[0]['cookies']);
        self::assertSame([['name' => '_srv', 'http_only' => false]], $read->getServerPages()[0]['cookies']);
    }

    /**
     * A refusal raised inside an update
     *
     * @return never
     * @throws \RuntimeException
     */
    private static function refuse(): never
    {
        throw new \RuntimeException('refused');
    }
}
