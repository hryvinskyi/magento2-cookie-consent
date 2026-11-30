<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Attention;

use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;
use Hryvinskyi\CookieConsent\Api\Data\GuardMode;
use Hryvinskyi\CookieConsent\Model\Attention\Provider\StrictGuardWaitingItem;
use Hryvinskyi\CookieConsent\Model\Attention\Provider\UnreviewedTrackersItem;
use Hryvinskyi\CookieConsent\Model\Attention\UnreviewedTrackerCountInterface;
use Hryvinskyi\CookieConsent\Model\Observation\ReportRowsInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Attention\Fake\AttentionItemFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake\GuardSettingsFake;
use PHPUnit\Framework\TestCase;

/**
 * The module's two attention items: trackers declared without review, and names the strict guard refuses
 */
class ProvidersTest extends TestCase
{
    public function testNoUnreviewedTrackerNoItem(): void
    {
        self::assertSame([], $this->unreviewed(0)->items(null));
    }

    public function testOneUnreviewedTrackerIsAWarningInTheSingular(): void
    {
        $item = $this->only($this->unreviewed(1)->items(2));

        self::assertSame(AttentionSeverity::Warning, $item->getSeverity());
        self::assertSame('1 tracker was added automatically and is not reviewed', $item->getTitle());
        self::assertSame('Open Observed', $item->getActionLabel());
        self::assertSame('hryvinskyi_cookieconsent/observed/index', $item->getActionRoute());
        self::assertSame(['tab' => 'declared'], $item->getActionParams());
    }

    public function testSeveralUnreviewedTrackersAreCounted(): void
    {
        self::assertSame(
            '4 trackers were added automatically and are not reviewed',
            $this->only($this->unreviewed(4)->items(null))->getTitle()
        );
    }

    public function testAStrictGuardWithWaitingNamesIsAnError(): void
    {
        $item = $this->only($this->strict(GuardMode::Strict, 3)->items(1));

        self::assertSame(AttentionSeverity::Error, $item->getSeverity());
        self::assertSame('strict_guard_waiting', $item->getCode());
        self::assertSame('3 names are refused until they are declared', $item->getTitle());
        self::assertSame('Open Observed', $item->getActionLabel());
        self::assertSame('hryvinskyi_cookieconsent/observed/index', $item->getActionRoute());
    }

    public function testOneWaitingNameIsInTheSingular(): void
    {
        self::assertSame(
            '1 name is refused until it is declared',
            $this->only($this->strict(GuardMode::Strict, 1)->items(null))->getTitle()
        );
    }

    public function testAStrictGuardWithNothingWaitingNoItem(): void
    {
        self::assertSame([], $this->strict(GuardMode::Strict, 0)->items(1));
    }

    public function testAGuardThatIsNotStrictNoItemWhateverWaits(): void
    {
        self::assertSame([], $this->strict(GuardMode::Declared, 5)->items(null));
        self::assertSame([], $this->strict(GuardMode::Off, 5)->items(1));
    }

    public function testForEveryStoreViewTheGuardOfEachStorefrontIsRead(): void
    {
        $guard = new GuardSettingsFake(GuardMode::Declared);
        $this->provider($guard, 2)->items(null);

        self::assertSame([1, 2, 3], $guard->modeReads);
    }

    private function unreviewed(int $count): UnreviewedTrackersItem
    {
        $counter = new class ($count) implements UnreviewedTrackerCountInterface {
            public function __construct(private readonly int $count)
            {
            }

            public function count(): int
            {
                return $this->count;
            }
        };

        return new UnreviewedTrackersItem($counter, new AttentionItemFactoryFake());
    }

    private function strict(GuardMode $mode, int $waiting): StrictGuardWaitingItem
    {
        return $this->provider(new GuardSettingsFake($mode), $waiting);
    }

    private function provider(GuardSettingsFake $guard, int $waiting): StrictGuardWaitingItem
    {
        $inbox = $this->createMock(ReportRowsInterface::class);
        $inbox->method('countWaiting')->willReturn($waiting);

        return new StrictGuardWaitingItem(
            $guard,
            new StorefrontStoresFake([1, 2, 3]),
            $inbox,
            new AttentionItemFactoryFake()
        );
    }

    /**
     * The one item of a list
     *
     * @param list<AttentionItemInterface> $items
     * @return AttentionItemInterface
     */
    private function only(array $items): AttentionItemInterface
    {
        self::assertCount(1, $items);

        return $items[0];
    }
}
