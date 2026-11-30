<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Document\Adapter;

use Hryvinskyi\CookieConsent\Model\Document\Adapter\ZonedTimeFormatter;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ScopeResolverInterface;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Stdlib\DateTime;
use Magento\Framework\Stdlib\DateTime\Intl\DateFormatterFactory;
use Magento\Framework\Stdlib\DateTime\Timezone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Times through the platform's real date formatter: the reader's locale and zone decide, never the store's
 */
class ZonedTimeFormatterTest extends TestCase
{
    /** 13 November 2026, 20:41:55 UTC */
    private const WINTER = 1794602515;
    /** 1 July 2026, 12:00:00 UTC */
    private const SUMMER = 1782907200;

    public function testTheDayAndTheTimeAreInTheReadersZone(): void
    {
        $times = $this->times('en_GB', 'Europe/Berlin');

        self::assertSame('13 November 2026, 21:41:55', $times->dateTime(self::WINTER));
        self::assertSame('13 November 2026', $times->date(self::WINTER));
    }

    public function testTheDayIsInTheReadersLanguage(): void
    {
        self::assertSame('13. November 2026', $this->times('de_DE', 'Europe/Berlin')->date(self::WINTER));
    }

    /**
     * @return array<string, array{string, int, string}>
     */
    public static function offsets(): array
    {
        return [
            'winter time' => ['Europe/Berlin', self::WINTER, 'UTC+1'],
            'summer time' => ['Europe/Berlin', self::SUMMER, 'UTC+2'],
            'half an hour ahead' => ['Asia/Kolkata', self::WINTER, 'UTC+5:30'],
            'behind' => ['America/St_Johns', self::WINTER, 'UTC-3:30'],
            'none' => ['UTC', self::WINTER, 'UTC'],
        ];
    }

    #[DataProvider('offsets')]
    public function testTheOffsetIsTheZonesAtThatMoment(string $zone, int $at, string $offset): void
    {
        self::assertSame($offset, $this->times('en_GB', $zone)->offset($at));
    }

    private function times(string $locale, string $zone): ZonedTimeFormatter
    {
        $timezone = new Timezone(
            $this->createMock(ScopeResolverInterface::class),
            $this->createMock(ResolverInterface::class),
            $this->createMock(DateTime::class),
            $this->createMock(ScopeConfigInterface::class),
            'store',
            'general/locale/timezone',
            new DateFormatterFactory()
        );

        return new ZonedTimeFormatter($timezone, $locale, $zone);
    }
}
