<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check;

use Hryvinskyi\CookieConsent\Model\Check\CheckMoveRefusedException;
use Hryvinskyi\CookieConsent\Model\Check\CheckOutcome;
use Hryvinskyi\CookieConsent\Model\Check\CheckRun;
use PHPUnit\Framework\TestCase;

/**
 * A run's moves: what it takes, what it refuses, when it times out, and how many pages it visits
 *
 * @phpstan-import-type CheckObservation from CheckRun
 */
class CheckRunTest extends TestCase
{
    /** @var CheckKit */
    private CheckKit $kit;

    protected function setUp(): void
    {
        $this->kit = new CheckKit();
    }

    public function testTheLoopVisitsEveryStageInOrderAndEveryPerPageStageOnEveryPage(): void
    {
        $run = $this->newRun(['/', '/gear.html']);

        self::assertSame(
            [
                ['stage' => 'start', 'page' => ''],
                ['stage' => 'inventory', 'page' => ''],
                ['stage' => 'cleared', 'page' => ''],
                ['stage' => 'before', 'page' => '/'],
                ['stage' => 'before', 'page' => '/gear.html'],
                ['stage' => 'reject', 'page' => ''],
                ['stage' => 'after_reject', 'page' => '/'],
                ['stage' => 'after_reject', 'page' => '/gear.html'],
                ['stage' => 'inventory', 'page' => ''],
                ['stage' => 'cleared', 'page' => ''],
                ['stage' => 'accept', 'page' => ''],
                ['stage' => 'gpc', 'page' => ''],
            ],
            $this->kit->plan->steps($run)
        );
    }

    public function testAReportOfAnotherStageIsRefused(): void
    {
        $run = $this->newRun();

        $this->expectExceptionObject(new CheckMoveRefusedException(CheckMoveRefusedException::OUT_OF_ORDER));

        $run->receive('start', $this->report('inventory'), 100);
    }

    public function testAReportAfterTheRunFinishedIsRefused(): void
    {
        $run = $this->newRun();
        $run->finish([], 100);

        $this->expectExceptionObject(new CheckMoveRefusedException(CheckMoveRefusedException::CLOSED));

        $run->receive('start', $this->report('start'), 100);
    }

    public function testTheFortyFirstReportIsRefused(): void
    {
        $run = $this->newRun();
        for ($report = 0; $report < CheckRun::REPORT_LIMIT; $report++) {
            $run->receive('start', $this->report('start'), 100);
        }

        self::assertFalse($run->isOpenAt(100));
        $this->expectExceptionObject(new CheckMoveRefusedException(CheckMoveRefusedException::LIMIT));

        $run->receive('start', $this->report('start'), 100);
    }

    public function testARunTimesOutTenMinutesAfterItsStartOrTwoAfterItsLastReport(): void
    {
        $run = $this->newRun();

        self::assertSame(CheckOutcome::Running, $run->outcomeAt(CheckRun::START_TIMEOUT));
        self::assertSame(CheckOutcome::TimedOut, $run->outcomeAt(CheckRun::START_TIMEOUT + 1));

        $run->receive('start', $this->report('start'), 500);

        self::assertSame(CheckOutcome::Running, $run->outcomeAt(500 + CheckRun::REPORT_TIMEOUT));
        self::assertSame(CheckOutcome::TimedOut, $run->outcomeAt(501 + CheckRun::REPORT_TIMEOUT));
    }

    public function testAPageIsAddedAfterTheHomePageOnceAndNeverPastThree(): void
    {
        $run = $this->newRun(['/', '/cart']);
        $run->addPage('/gear.html');
        $run->addPage('/gear.html');
        $run->addPage('/sale.html');

        self::assertSame(['/', '/gear.html', '/cart'], $run->getPages());
    }

    public function testAStopKeepsARunThatEndedAsItEnded(): void
    {
        $run = $this->newRun();
        $run->finish([], 100);
        $run->stop([], 200);

        self::assertSame(CheckOutcome::Finished, $run->getStoredOutcome());
        self::assertSame(100, $run->getFinishedAt());
    }

    /**
     * @param list<string> $pages
     * @return CheckRun
     */
    private function newRun(array $pages = ['/']): CheckRun
    {
        return new CheckRun(1, 9, 'hash', 'f', 'opt_in', true, $pages, 0);
    }

    /**
     * @param string $stage
     * @return CheckObservation
     */
    private function report(string $stage): array
    {
        return $this->kit->reader->read(['stage' => $stage, 'page' => '/'], []);
    }
}
