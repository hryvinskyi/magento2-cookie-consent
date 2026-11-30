<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Model\Export\RecordCsv;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake\StoreCodesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\ConsentRecordFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Fake\Ids;
use Hryvinskyi\DocumentExport\Model\Csv\CsvCell;
use Hryvinskyi\DocumentExport\Model\Csv\CsvLine;
use Hryvinskyi\DocumentExport\Model\Csv\FormulaGuard;
use PHPUnit\Framework\TestCase;

/**
 * The file opens with the byte-order mark and the header; each record is one row in the header's order, its times
 * in UTC ISO 8601, its client text neutralised, the test column only when tests are exported
 */
class RecordCsvTest extends TestCase
{
    private const HASH = 'a3f1c2d4e5b6978812ab34cd56ef7890a1b2c3d4e5f60718293a4b5c6d7e8f90';

    public function testTheOpeningIsTheByteOrderMarkAndTheHeader(): void
    {
        self::assertSame(
            "\xEF\xBB\xBF" . 'Recorded at (UTC),Consent ID,Replaces ID,Store view,Revision,Policy hash,Choice,'
            . 'Allowed categories,Decided at (UTC),Made in,Page,IP address,User agent' . "\r\n",
            $this->csv()->opening(false)
        );
    }

    public function testTheHeaderHasTheTestColumnBeforeTheAddressWhenTestsAreExported(): void
    {
        self::assertStringContainsString(',Made in,Page,Test,IP address,User agent', $this->csv()->opening(true));
    }

    public function testARecordIsOneRowInTheHeadersOrder(): void
    {
        $record = (new ConsentRecordFactoryFake())->create(
            Ids::of(2),
            2,
            self::HASH,
            4,
            DecisionMethod::Custom,
            ['necessary', 'statistics'],
            1794528000,
            1794528002,
            '=cmd|calc!A1',
            Ids::of(1),
            '203.0.113.0',
            false,
            '/women.html',
            DecisionSource::Preferences
        );

        self::assertSame(
            '2026-11-13T00:00:02Z,' . Ids::of(2) . ',' . Ids::of(1) . ',french,4,' . self::HASH
            . ',custom,necessary statistics,2026-11-13T00:00:00Z,preferences,/women.html,203.0.113.0,'
            . "'=cmd|calc!A1\r\n",
            $this->csv()->rows([$record], false)
        );
    }

    public function testATestRecordSaysYesAndAnAddressNotKeptIsEmpty(): void
    {
        $factory = new ConsentRecordFactoryFake();
        $test = $factory->create(
            Ids::of(3),
            9,
            self::HASH,
            1,
            DecisionMethod::RejectAll,
            ['necessary'],
            1794528000,
            1794528001,
            'a',
            null,
            null,
            true
        );
        $real = $factory->create(
            Ids::of(4),
            1,
            self::HASH,
            1,
            DecisionMethod::AcceptAll,
            ['necessary'],
            1794528000,
            1794528001,
            'b'
        );

        $rows = explode("\r\n", $this->csv()->rows([$test, $real], true));

        self::assertSame(
            '2026-11-13T00:00:01Z,' . Ids::of(3) . ',,9,1,' . self::HASH
            . ',reject_all,necessary,2026-11-13T00:00:00Z,unknown,,yes,,a',
            $rows[0],
            'A store view that is gone is written as its id.'
        );
        self::assertStringEndsWith(',unknown,,,,b', $rows[1]);
        self::assertSame('', $rows[2]);
    }

    private function csv(): RecordCsv
    {
        return new RecordCsv(
            new CsvLine(new CsvCell(new FormulaGuard())),
            new StoreCodesFake([1 => 'default', 2 => 'french'])
        );
    }
}
