<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Model\Runtime\VisitsPart;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Report\Fake\BrowserReportSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\StoreRestAddressFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Visit\Fake\VisitSettingsFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The visit reporter is on the page while the module is on for the store, visits are counted and some sessions
 * report; its slice is the observation sample and the store's visits address, read from the settings alone
 */
class VisitsPartTest extends TestCase
{
    public function testItIsTheVisitsFileOfThisModule(): void
    {
        $part = $this->part();

        self::assertSame('visits', $part->getCode());
        self::assertSame('Hryvinskyi_CookieConsent::js/runtime/visits.js', $part->getFileId());
    }

    /**
     * @return array<string, array{bool, bool, float, bool}>
     */
    public static function states(): array
    {
        return [
            'on, counting, a share reports' => [true, true, 0.1, true],
            'on, counting, every session reports' => [true, true, 1.0, true],
            'on, counting, no session reports' => [true, true, 0.0, false],
            'on, not counting' => [true, false, 0.1, false],
            'off, counting' => [false, true, 0.1, false],
        ];
    }

    #[DataProvider('states')]
    public function testItIsActiveWhileTheModuleIsOnVisitsAreCountedAndSomeSessionsReport(
        bool $enabled,
        bool $counting,
        float $sample,
        bool $active
    ): void {
        $part = $this->part(new ConsentSettingsFake($enabled), new VisitSettingsFake($counting), $sample);

        self::assertSame($active, $part->isActive(1));
    }

    public function testAStoreWithTheModuleOffHasNoVisitReporterWhileTheOthersKeepIt(): void
    {
        $consent = new ConsentSettingsFake();
        $consent->disabledStores = [9];
        $part = $this->part($consent);

        self::assertTrue($part->isActive(1));
        self::assertFalse($part->isActive(9));
    }

    public function testTheSliceIsExactlyTheSampleAndTheStoresVisitsAddress(): void
    {
        $part = $this->part(sample: 0.4);

        self::assertSame(
            ['sample' => 0.4, 'endpoint' => 'https://shop.example/rest/store2/V1/cookie-consent/visits'],
            $part->config(2)
        );
        self::assertSame($part->config(2), $part->config(2));
    }

    private function part(
        ConsentSettingsFake $consent = new ConsentSettingsFake(),
        VisitSettingsFake $visits = new VisitSettingsFake(),
        float $sample = 0.1
    ): VisitsPart {
        return new VisitsPart(
            $consent,
            $visits,
            new BrowserReportSettingsFake(sample: $sample),
            new StoreRestAddressFake()
        );
    }
}
