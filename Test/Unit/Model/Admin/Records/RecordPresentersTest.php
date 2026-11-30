<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Records;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordExportPresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordPagePresenter;
use Hryvinskyi\CookieConsent\Model\Record\Search\RecordPage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The Records page reads a record, a record opened, a page of the list and an export exactly as the data contract
 * (`records-data.json`) writes them, which the island's tests read as the server's answers
 */
class RecordPresentersTest extends TestCase
{
    public function testARecordIsPresentedAsTheContractsRow(): void
    {
        $row = RecordsFixture::at('row');

        self::assertSame($row, RecordsFixture::rows()->row(RecordsFixture::record($row)));
    }

    public function testARecordOpenedIsPresentedAsTheContractsDetail(): void
    {
        self::assertSame(
            RecordsFixture::at('opened', 'detail'),
            RecordsFixture::details()->detail(RecordsFixture::detail())
        );
    }

    public function testAnExportIsPresentedAsTheContractsExport(): void
    {
        self::assertSame(RecordsFixture::at('export'), (new RecordExportPresenter())->export(RecordsFixture::export()));
    }

    public function testAPageOfTheListCarriesItsRowsItsCursorAndItsCount(): void
    {
        $row = RecordsFixture::at('row');
        $page = new RecordPage([RecordsFixture::record($row)], 100000, true, 801);

        self::assertSame(
            ['records' => [$row], 'next' => 801, 'total' => 100000, 'capped' => true],
            (new RecordPagePresenter(RecordsFixture::rows()))->page($page)
        );
        self::assertSame(
            ['records' => [], 'next' => null, 'total' => 0, 'capped' => false],
            (new RecordPagePresenter(RecordsFixture::rows()))->page(new RecordPage([], 0, false))
        );
    }

    /**
     * @return array<string, array{DecisionMethod}>
     */
    public static function methods(): array
    {
        $methods = [];
        foreach (DecisionMethod::cases() as $method) {
            $methods[$method->value] = [$method];
        }

        return $methods;
    }

    #[DataProvider('methods')]
    public function testEveryMethodIsPresentedByItsCode(DecisionMethod $method): void
    {
        $row = ['method' => $method->value, 'allowed' => []] + RecordsFixture::at('row');

        self::assertSame($method->value, RecordsFixture::rows()->row(RecordsFixture::record($row))['method']);
    }

    /**
     * @return array<string, array{DecisionSource}>
     */
    public static function sources(): array
    {
        $sources = [];
        foreach (DecisionSource::cases() as $source) {
            $sources[$source->value] = [$source];
        }

        return $sources;
    }

    #[DataProvider('sources')]
    public function testEverySourceIsPresentedByItsCode(DecisionSource $source): void
    {
        $row = ['source' => $source->value] + RecordsFixture::at('row');

        self::assertSame($source->value, RecordsFixture::rows()->row(RecordsFixture::record($row))['source']);
    }

    public function testAllowedNamesTheGrantedCategoriesButTheEssentialOneAndACategoryNoLongerNamedByItsCode(): void
    {
        $row = ['method' => 'custom', 'allowed' => ['Statistics', 'Retired']] + RecordsFixture::at('row');

        $presented = RecordsFixture::rows()->row(RecordsFixture::record($row));

        self::assertSame(['Statistics', 'retired'], $presented['allowed']);
    }
}
