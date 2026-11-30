<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Status;

use Hryvinskyi\CookieConsent\Model\Status\SwitchOnMoments;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\MilestonesFake;
use PHPUnit\Framework\TestCase;

/**
 * The switch-on moments per scope, a store view falling back to its website and a website to the default scope, and
 * the first moment kept for good
 */
class SwitchOnMomentsTest extends TestCase
{
    /**
     * @var MilestonesFake
     */
    private MilestonesFake $milestones;

    /**
     * @var SwitchOnMoments
     */
    private SwitchOnMoments $moments;

    protected function setUp(): void
    {
        $this->milestones = new MilestonesFake();
        $this->moments = new SwitchOnMoments($this->milestones);
    }

    public function testSwitchingOnTheDefaultScopeKeepsItsMomentAndTheFirstMoment(): void
    {
        $this->moments->switchedOn('default', 0, 1000);

        self::assertSame(1000, $this->milestones->get('banner_on_default'));
        self::assertSame(1000, $this->moments->firstSwitchedOn());
    }

    public function testAStoreViewWithoutItsOwnMomentReadsItsWebsitesElseTheDefaultScopes(): void
    {
        $this->moments->switchedOn('default', 0, 1000);
        $this->moments->switchedOn('websites', 2, 2000);

        self::assertSame(2000, $this->moments->forStore(4, 2));
        self::assertSame(1000, $this->moments->forStore(1, 1));
        self::assertSame(1000, $this->moments->firstSwitchedOn(), 'a later switch-on keeps the first moment');
    }

    public function testSwitchingOffForgetsTheScopesMomentButNeverTheFirst(): void
    {
        $this->moments->switchedOn('websites', 2, 2000);

        $this->moments->switchedOff('websites', 2);

        self::assertNull($this->moments->forStore(4, 2));
        self::assertSame(2000, $this->moments->firstSwitchedOn());
    }

    public function testAStoreViewKeepsItsOwnMomentAheadOfItsWebsites(): void
    {
        $this->moments->switchedOn('websites', 2, 2000);
        $this->moments->switchedOn('stores', 4, 3000);

        self::assertSame(3000, $this->moments->forStore(4, 2));
        self::assertSame(2000, $this->moments->forStore(5, 2), 'a sibling store view reads the website');

        $this->moments->switchedOff('stores', 4);

        self::assertSame(2000, $this->moments->forStore(4, 2));
        self::assertSame(2000, $this->moments->firstSwitchedOn());
    }

    public function testAnUnknownScopeKeepsNoMoment(): void
    {
        $this->moments->switchedOn('groups', 1, 3000);
        $this->moments->switchedOff('groups', 1);

        self::assertSame([], $this->milestones->calls);
        self::assertNull($this->moments->firstSwitchedOn());
    }
}
