<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Status;

use Hryvinskyi\CookieConsent\Api\BannerSettingsInterface;
use Hryvinskyi\CookieConsent\Api\Data\BannerLayout;
use Hryvinskyi\CookieConsent\Api\Data\ColourScheme;
use Hryvinskyi\CookieConsent\Model\Config\Source\BannerLayouts;
use Hryvinskyi\CookieConsent\Model\Status\BannerLiveness;
use Hryvinskyi\CookieConsent\Model\Status\Fact\LayoutFact;
use Hryvinskyi\CookieConsent\Model\Status\Fact\LifetimeFact;
use Hryvinskyi\CookieConsent\Model\Status\Fact\RevisionFact;
use Hryvinskyi\CookieConsent\Model\Status\StatusFact;
use Hryvinskyi\CookieConsent\Model\Status\SwitchOnMoments;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyRevisionFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake\DateWordingFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake\StatusFactFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake\StoreWebsitesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Status\Fake\ScopedSwitchFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\MilestonesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake\RevisionDateFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The module's three status facts, worded: the revision, how long a choice lasts, the layout
 */
class FactsTest extends TestCase
{
    public function testALiveRevisionSaysSinceWhen(): void
    {
        self::assertSame(['revision', 'Revision', '4, since day 2026-11-02'], $this->revision([1 => '1'], 4)[0]);
    }

    public function testALiveRevisionWithoutADateIsItsNumber(): void
    {
        self::assertSame(['revision', 'Revision', '5'], $this->revision([1 => '1'], 5)[0]);
    }

    public function testARevisionWhileTheBannerIsOffIsNotShownYet(): void
    {
        self::assertSame(['revision', 'Revision', '4, not shown yet'], $this->revision([], 4)[0]);
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function lifetimes(): array
    {
        return [
            'six months' => [183, '6 months'],
            'twelve months' => [365, '12 months'],
            'thirteen months' => [395, '13 months'],
            'a lifetime the settings do not offer' => [200, '200 days'],
        ];
    }

    #[DataProvider('lifetimes')]
    public function testALifetimeTheSettingsOfferIsInMonthsAnyOtherInDays(int $days, string $worded): void
    {
        $fact = (new LifetimeFact(new ConsentSettingsFake(lifetime: $days * 86400), new StatusFactFactoryFake()))
            ->facts(1)[0];

        self::assertSame(
            ['lifetime', 'A choice lasts', $worded],
            [$fact->getCode(), $fact->getLabel(), $fact->getValue()]
        );
    }

    public function testTheLayoutIsWordedAsTheSettingsWordItWithItsScheme(): void
    {
        $settings = $this->createMock(BannerSettingsInterface::class);
        $settings->method('getLayout')->with(0)->willReturn(BannerLayout::Box);
        $settings->method('getColourScheme')->with(0)->willReturn(ColourScheme::Light);

        $fact = (new LayoutFact($settings, new BannerLayouts(), new StatusFactFactoryFake()))->facts(null)[0];

        self::assertSame(['layout', 'Layout', 'Corner box, light'], [
            $fact->getCode(),
            $fact->getLabel(),
            $fact->getValue(),
        ]);
    }

    public function testAFactWithoutAValueIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new StatusFact('revision', 'Revision', ' ');
    }

    public function testAFactCodeOutsideItsGrammarIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new StatusFact('Revision', 'Revision', '4');
    }

    /**
     * The revision fact, with the banner's switch per website as given
     *
     * @param array<int, string> $switches website id → the switch's value there
     * @param int $revision
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function revision(array $switches, int $revision): array
    {
        $fact = new RevisionFact(
            new PolicyRevisionFake($revision),
            new RevisionDateFake([4 => '2026-11-02T10:00:00Z']),
            new BannerLiveness(
                new ScopedSwitchFake($switches),
                new StoreWebsitesFake(),
                new SwitchOnMoments(new MilestonesFake())
            ),
            new DateWordingFake(),
            new StatusFactFactoryFake()
        );

        return array_map(
            static fn ($one): array => [$one->getCode(), $one->getLabel(), $one->getValue()],
            $fact->facts(null)
        );
    }
}
