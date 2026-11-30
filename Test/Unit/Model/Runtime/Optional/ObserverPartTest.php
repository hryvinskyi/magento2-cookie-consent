<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Model\Config\ObservationSettings;
use Hryvinskyi\CookieConsent\Model\Config\ObservationSettingsRange;
use Hryvinskyi\CookieConsent\Model\Runtime\ObserverPart;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\ObservationSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report\Fake\BrowserReportSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The observer is on the page while the inbox takes sightings and some sessions report, and its slice is the share
 * of sessions that report, read from the settings alone
 */
class ObserverPartTest extends TestCase
{
    public function testItIsTheObserverFileOfThisModule(): void
    {
        $part = new ObserverPart(new ObservationSettingsFake(), new BrowserReportSettingsFake());

        self::assertSame('observer', $part->getCode());
        self::assertSame('Hryvinskyi_CookieConsent::js/runtime/observer.js', $part->getFileId());
    }

    /**
     * @return array<string, array{bool, float, bool}>
     */
    public static function states(): array
    {
        return [
            'sightings taken, a share reports' => [true, 0.1, true],
            'sightings taken, every session reports' => [true, 1.0, true],
            'sightings taken, no session reports' => [true, 0.0, false],
            'no sightings taken' => [false, 0.5, false],
        ];
    }

    #[DataProvider('states')]
    public function testItIsActiveWhileTheInboxTakesSightingsAndSomeSessionsReport(
        bool $enabled,
        float $sample,
        bool $active
    ): void {
        $part = new ObserverPart(
            new ObservationSettingsFake($enabled),
            new BrowserReportSettingsFake(sample: $sample)
        );

        self::assertSame($active, $part->isActive(1));
        self::assertSame($active, $part->isActive(9));
    }

    public function testAStoreWhoseWebsiteCollectsNoNamesHasNoObserverWhileTheOthersKeepIt(): void
    {
        $settings = new ObservationSettingsFake(offForStores: [9]);
        $part = new ObserverPart($settings, new BrowserReportSettingsFake(sample: 0.5));

        self::assertTrue($part->isActive(1));
        self::assertFalse($part->isActive(9));
        self::assertSame([1, 9], $settings->askedStores);
    }

    public function testTheSliceIsExactlyTheSample(): void
    {
        $part = new ObserverPart(new ObservationSettingsFake(), new BrowserReportSettingsFake(sample: 0.4));

        self::assertSame(['sample' => 0.4], $part->config(1));
        self::assertSame($part->config(1), $part->config(7));
    }

    public function testTheSliceBuiltFromTheFixturesSettingsIsTheFixturesSlice(): void
    {
        $observer = Vectors::map(Vectors::load('slices')['observer'] ?? null, 'observer');
        $stored = Vectors::map($observer['settings'] ?? null, 'observer.settings');
        $settings = new ObservationSettings(
            new ScopeConfigFake([
                ObservationSettings::XML_PATH_ENABLED => Vectors::string($stored, 'enabled'),
                ObservationSettings::XML_PATH_SAMPLE => Vectors::string($stored, 'sample'),
            ]),
            new ObservationSettingsRange()
        );
        $part = new ObserverPart($settings, $settings);

        self::assertTrue($part->isActive(1));
        self::assertSame(Vectors::map($observer['slice'] ?? null, 'observer.slice'), $part->config(1));
    }
}
