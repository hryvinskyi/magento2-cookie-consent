<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Status;

use Hryvinskyi\CookieConsent\Model\Status\BannerLiveness;
use Hryvinskyi\CookieConsent\Model\Status\SetupProgress;
use Hryvinskyi\CookieConsent\Model\Status\SwitchOnMoments;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake\StoreWebsitesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake\ScopedSwitchFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\MilestonesFake;
use PHPUnit\Framework\TestCase;

/**
 * Setup is finished once, at its first moment; the installation is set up once finished, once ever switched on, or
 * while live
 */
class SetupProgressTest extends TestCase
{
    /**
     * @var MilestonesFake
     */
    private MilestonesFake $milestones;

    /**
     * @var ClockFake
     */
    private ClockFake $clock;

    /**
     * @var ScopedSwitchFake
     */
    private ScopedSwitchFake $config;

    protected function setUp(): void
    {
        $this->milestones = new MilestonesFake();
        $this->clock = new ClockFake(5000);
        $this->config = new ScopedSwitchFake();
    }

    public function testAFreshInstallationIsNotSetUp(): void
    {
        self::assertFalse($this->progress()->isSetUp());
        self::assertNull($this->progress()->getSetupFinishedAt());
    }

    public function testFinishingSetupKeepsTheFirstMoment(): void
    {
        $progress = $this->progress();
        $progress->markSetupFinished();
        $this->clock->now = 9000;

        $progress->markSetupFinished();

        self::assertSame(5000, $progress->getSetupFinishedAt());
        self::assertTrue($progress->isSetUp());
    }

    public function testABannerSwitchedOnOnceCountsAsSetUpAfterItIsSwitchedOff(): void
    {
        $moments = new SwitchOnMoments($this->milestones);
        $moments->switchedOn('default', 0, 100);
        $moments->switchedOff('default', 0);

        self::assertTrue($this->progress()->isSetUp());
        self::assertNull($this->progress()->getSetupFinishedAt());
    }

    public function testALiveBannerCountsAsSetUpEvenWithoutAKeptMoment(): void
    {
        $this->config->byWebsite = [1 => '1'];

        self::assertTrue($this->progress()->isSetUp());
    }

    private function progress(): SetupProgress
    {
        $moments = new SwitchOnMoments($this->milestones);

        return new SetupProgress(
            $this->milestones,
            $this->clock,
            $moments,
            new BannerLiveness($this->config, new StoreWebsitesFake(), $moments)
        );
    }
}
