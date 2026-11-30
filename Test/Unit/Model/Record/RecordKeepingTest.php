<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record;

use Hryvinskyi\CookieConsent\Model\Client\AddressMode;
use Hryvinskyi\CookieConsent\Model\Record\RecordKeeping;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Category\Fake\StoreIdsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\AddressModesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Purge\Fake\RetentionFake;
use PHPUnit\Framework\TestCase;

/**
 * What a record keeps, stated from the settings: the retention, the address mode of one store view or of all, and
 * the user agent
 */
class RecordKeepingTest extends TestCase
{
    public function testTheRetentionIsTheSettings(): void
    {
        self::assertSame(730, $this->keeping([1 => AddressMode::Nothing], 730)->getRetentionDays());
    }

    public function testOneStoreViewsModeIsItsOwn(): void
    {
        $keeping = $this->keeping([1 => AddressMode::Anonymised, 2 => AddressMode::Nothing]);

        self::assertSame('anonymised', $keeping->getAddressMode(1));
        self::assertSame('nothing', $keeping->getAddressMode(2));
    }

    public function testStoreViewsThatAgreeGiveTheirMode(): void
    {
        $keeping = $this->keeping([1 => AddressMode::Nothing, 2 => AddressMode::Nothing]);

        self::assertSame('nothing', $keeping->getAddressMode(null));
    }

    public function testStoreViewsThatDifferGiveNoMode(): void
    {
        $keeping = $this->keeping([1 => AddressMode::Anonymised, 2 => AddressMode::Nothing]);

        self::assertNull($keeping->getAddressMode(null));
    }

    public function testTheAdminStoreIsNoStoreViewToAgreeWith(): void
    {
        $keeping = $this->keeping([0 => AddressMode::Anonymised, 1 => AddressMode::Nothing, 2 => AddressMode::Nothing]);

        self::assertSame('nothing', $keeping->getAddressMode(null));
    }

    public function testTheUserAgentIsAlwaysKept(): void
    {
        self::assertTrue($this->keeping([1 => AddressMode::Nothing])->keepsUserAgent());
    }

    /**
     * @param array<int, AddressMode> $modes by store id; every key is a store
     * @param int $retentionDays
     * @return RecordKeeping
     */
    private function keeping(array $modes, int $retentionDays = 1095): RecordKeeping
    {
        return new RecordKeeping(
            new RetentionFake($retentionDays),
            new AddressModesFake($modes),
            new StoreIdsFake(array_keys($modes))
        );
    }
}
