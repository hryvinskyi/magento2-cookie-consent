<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check;

use Hryvinskyi\CookieConsent\Model\Check\AddressParts;
use Hryvinskyi\CookieConsent\Model\Check\ReportReader;
use PHPUnit\Framework\TestCase;

/**
 * A report as the server keeps it: only the stage's fields, lists capped, addresses cut to scheme, host and path,
 * and nothing that could carry a value
 */
class ReportReaderTest extends TestCase
{
    public function testOnlyTheFieldsOfTheStageAreKept(): void
    {
        $report = (new ReportReader(new AddressParts()))->read(
            ['stage' => 'cleared', 'page' => '/', 'cookies' => ['_track_id'], 'survivors' => ['_srv'], 'value' => 'x'],
            ['survivors']
        );

        self::assertSame([], $report['cookies']);
        self::assertSame(['_srv'], $report['survivors']);
        self::assertArrayNotHasKey('value', $report);
    }

    public function testNamesThatCouldCarryAValueAreDroppedAndTheListIsCapped(): void
    {
        $names = ['_ok', '_id=12345', 'a;b', 'with space', 'a,b', str_repeat('n', 256), ...array_map(
            static fn (int $index): string => 'name_' . $index,
            range(1, 250)
        )];
        $report = (new ReportReader(new AddressParts()))
            ->read(['stage' => 'before', 'page' => '/', 'cookies' => $names], ['cookies']);

        self::assertSame(ReportReader::NAME_LIMIT, count($report['cookies']));
        self::assertSame('_ok', $report['cookies'][0]);
        self::assertSame('name_1', $report['cookies'][1]);
        self::assertStringNotContainsString('12345', implode(' ', $report['cookies']));
    }

    public function testAddressesKeepSchemeHostAndPathAndAreCapped(): void
    {
        $addresses = [
            'https://user:secret@Tags.Example.net:8443/t.js?id=9#x',
            'javascript:alert(1)',
            ...array_map(static fn (int $index): string => 'https://cdn.example.com/' . $index . '.js', range(1, 120)),
        ];
        $report = (new ReportReader(new AddressParts()))
            ->read(['stage' => 'before', 'scripts' => $addresses], ['scripts']);

        self::assertSame('https://tags.example.net:8443/t.js', $report['scripts'][0]);
        self::assertCount(ReportReader::ADDRESS_LIMIT, $report['scripts']);
    }

    public function testAPageIsAPathWithoutItsQuery(): void
    {
        $reader = new ReportReader(new AddressParts());

        self::assertSame('/gear.html', $reader->path('/gear.html?utm=1#top'));
        self::assertSame('', $reader->path('//evil.example/x'));
        self::assertSame('', $reader->path('https://shop.example/'));
        self::assertSame('', $reader->path(7));
    }

    public function testAConsentIdThatIsNoUuidIsDropped(): void
    {
        $report = (new ReportReader(new AddressParts()))->read(
            ['stage' => 'accept', 'consent' => ['id' => 'nope', 'method' => 'accept_all', 'revision' => '3']],
            ['consent']
        );

        self::assertSame(['id' => '', 'method' => 'accept_all', 'revision' => 0], $report['consent']);
    }
}
