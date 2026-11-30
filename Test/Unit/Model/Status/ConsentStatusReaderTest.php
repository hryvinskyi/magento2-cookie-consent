<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Status;

use Hryvinskyi\CookieConsent\Model\Status\BannerLiveness;
use Hryvinskyi\CookieConsent\Model\Status\ConsentStatusReader;
use Hryvinskyi\CookieConsent\Model\Status\SetupProgress;
use Hryvinskyi\CookieConsent\Model\Status\StatusFacts;
use Hryvinskyi\CookieConsent\Model\Status\SwitchOnMoments;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyRevisionFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Statistics\Fake\ClockFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake\ConsentStatusFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake\FactProviderFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake\StoreWebsitesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake\ScopedSwitchFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\MilestonesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\RevisionDateFake;
use PHPUnit\Framework\TestCase;

/**
 * The status before setup, set up with the banner off, and live, with its moments, the revision's date and the facts
 * of every provider but a broken one
 */
class ConsentStatusReaderTest extends TestCase
{
    /**
     * @var ScopedSwitchFake
     */
    private ScopedSwitchFake $config;

    /**
     * @var MilestonesFake
     */
    private MilestonesFake $milestones;

    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    /**
     * @var array<string, FactProviderFake>
     */
    private array $providers;

    protected function setUp(): void
    {
        $this->config = new ScopedSwitchFake();
        $this->milestones = new MilestonesFake();
        $this->logger = new LoggerFake();
        $this->providers = [
            'first' => new FactProviderFake(['revision' => '4']),
            'broken' => new FactProviderFake([], true),
            'second' => new FactProviderFake(['layout' => 'Corner box, light', 'revision' => 'again']),
        ];
    }

    public function testBeforeSetupNothingIsLiveOrFinished(): void
    {
        $status = $this->reader()->forStore();

        self::assertFalse($status->isLive());
        self::assertFalse($status->isSetUp());
        self::assertSame(0, $status->getLiveStoreViews());
        self::assertNull($status->getSwitchedOnAt());
        self::assertNull($status->getSetupFinishedAt());
    }

    public function testSetUpWithTheBannerOffSaysWhenSetupWasFinished(): void
    {
        $this->milestones->moments['setup_finished'] = 7000;

        $status = $this->reader()->forStore();

        self::assertFalse($status->isLive());
        self::assertTrue($status->isSetUp());
        self::assertSame(7000, $status->getSetupFinishedAt());
    }

    public function testLiveSaysWhereAndSinceWhenAndTheRevisionsDate(): void
    {
        $this->config->byWebsite = [1 => '1'];
        $this->milestones->moments['banner_on_default'] = 8000;

        $status = $this->reader()->forStore(2);

        self::assertTrue($status->isLive());
        self::assertTrue($status->isSetUp());
        self::assertSame(1, $status->getLiveStoreViews(), 'the store view itself');
        self::assertSame(8000, $status->getSwitchedOnAt());
        self::assertSame(4, $status->getRevision());
        self::assertSame((int) strtotime('2026-11-02T10:00:00Z'), $status->getRevisionSince());
    }

    public function testTheFactsComeInProviderOrderTheFirstOfACodeKeptAndABrokenProviderLeftOutAndLogged(): void
    {
        $facts = $this->reader()->forStore(3)->getFacts();

        self::assertSame(
            [['revision', '4'], ['layout', 'Corner box, light']],
            array_map(static fn ($fact): array => [$fact->getCode(), $fact->getValue()], $facts)
        );
        self::assertSame([3], $this->providers['second']->asked);
        self::assertCount(1, $this->logger->records);
        self::assertSame('error', $this->logger->records[0]['level']);
        self::assertSame(
            ['provider' => FactProviderFake::class, 'message' => 'The provider broke.'],
            $this->logger->records[0]['context']
        );
    }

    public function testARevisionWithoutADateHasNone(): void
    {
        self::assertNull($this->reader(5)->forStore()->getRevisionSince());
    }

    private function reader(int $revision = 4): ConsentStatusReader
    {
        $moments = new SwitchOnMoments($this->milestones);
        $liveness = new BannerLiveness($this->config, new StoreWebsitesFake(), $moments);

        return new ConsentStatusReader(
            $liveness,
            new SetupProgress($this->milestones, new ClockFake(), $moments, $liveness),
            new PolicyRevisionFake($revision),
            new RevisionDateFake([4 => '2026-11-02T10:00:00Z']),
            new StatusFacts($this->logger, $this->providers),
            new ConsentStatusFactoryFake()
        );
    }
}
