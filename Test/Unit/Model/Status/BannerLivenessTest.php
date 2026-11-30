<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Status;

use Hryvinskyi\CookieConsent\Model\Status\BannerLiveness;
use Hryvinskyi\CookieConsent\Model\Status\SwitchOnMoments;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake\StoreWebsitesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake\ScopedSwitchFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\MilestonesFake;
use PHPUnit\Framework\TestCase;

/**
 * Whether the banner is live, on how many store views, and since when: read per store view, for one store view or
 * over every storefront store view for none
 */
class BannerLivenessTest extends TestCase
{
    /**
     * @var ScopedSwitchFake
     */
    private ScopedSwitchFake $config;

    /** Website id → its store view ids */
    private const STORES = [1 => [1, 2], 2 => [3], 3 => [4, 5]];

    /**
     * @var MilestonesFake
     */
    private MilestonesFake $milestones;

    protected function setUp(): void
    {
        $this->config = new ScopedSwitchFake([1 => '1', 2 => '0', 3 => '1'], [], self::STORES);
        $this->milestones = new MilestonesFake([
            'banner_on_default' => 1000,
            'banner_on_website_3' => 3000,
        ]);
    }

    public function testEveryStoreViewCountsTheStoreViewsThatAreOn(): void
    {
        $liveness = $this->liveness();

        self::assertTrue($liveness->isLive(null));
        self::assertSame(4, $liveness->liveStoreViews(null), 'the store views of websites 1 and 3; website 2 is off');
        self::assertSame(1000, $liveness->switchedOnAt(null), 'the earliest of the store views that are on');
    }

    public function testOneStoreViewReadsItselfOnly(): void
    {
        $liveness = $this->liveness();

        self::assertTrue($liveness->isLive(5));
        self::assertSame(1, $liveness->liveStoreViews(5));
        self::assertSame(3000, $liveness->switchedOnAt(5));
        self::assertFalse($liveness->isLive(3));
        self::assertSame(0, $liveness->liveStoreViews(3));
        self::assertNull($liveness->switchedOnAt(3), 'off: no moment, whatever is kept');
    }

    public function testAStoreViewsOwnSwitchOutweighsItsWebsites(): void
    {
        $this->config->byStore = [2 => '0', 3 => '1'];
        $this->milestones->moments['banner_on_store_3'] = 500;

        $liveness = $this->liveness();

        self::assertFalse($liveness->isLive(2), 'switched off on its own while its website is on');
        self::assertTrue($liveness->isLive(1), 'its sibling keeps the website\'s switch');
        self::assertTrue($liveness->isLive(3), 'switched on on its own while its website is off');
        self::assertSame(500, $liveness->switchedOnAt(3));
        self::assertSame(4, $liveness->liveStoreViews(null), 'store views 1, 3, 4 and 5');
        self::assertSame(500, $liveness->switchedOnAt(null));
    }

    public function testEveryReadIsAtTheStoreViewsScope(): void
    {
        $this->liveness()->isLive(null);

        self::assertSame(
            ['stores'],
            array_values(array_unique(array_column($this->config->reads, 1)))
        );
    }

    public function testABannerSwitchedOnPastTheSaveIsLiveWithoutAMoment(): void
    {
        $this->milestones->moments = [];

        self::assertTrue($this->liveness()->isLive(null));
        self::assertNull($this->liveness()->switchedOnAt(null));
    }

    public function testNoStoreViewOnIsNotLive(): void
    {
        $this->config->byWebsite = [];
        $this->config->default = '0';

        self::assertFalse($this->liveness()->isLive(null));
        self::assertSame(0, $this->liveness()->liveStoreViews(null));
    }

    public function testAStoreViewWithoutAStorefrontIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->liveness()->isLive(99);
    }

    private function liveness(): BannerLiveness
    {
        return new BannerLiveness(
            $this->config,
            new StoreWebsitesFake(self::STORES),
            new SwitchOnMoments($this->milestones)
        );
    }
}
