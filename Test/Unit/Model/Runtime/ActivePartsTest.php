<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime;

use Hryvinskyi\CookieConsent\Model\Runtime\ActiveParts;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPool;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimePartFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A part is on the page only when it says so and answers with plain JSON data; anything else leaves it out, logged
 */
class ActivePartsTest extends TestCase
{
    public function testActivePartsKeepPoolOrderWithTheirSlices(): void
    {
        $logger = new LoggerFake();
        $active = $this->activeParts([
            new RuntimePartFake('config'),
            new RuntimePartFake('gates', null, true, ['codes' => ['necessary', 'marketing']]),
            new RuntimePartFake('sweep', null, false, ['ignored' => true]),
        ], $logger)->forStore(1);

        self::assertSame(['config', 'gates'], array_keys($active));
        self::assertSame([], $active['config']['slice']);
        self::assertSame(['codes' => ['necessary', 'marketing']], $active['gates']['slice']);
        self::assertSame([], $logger->records);
    }

    public function testAPartWhoseActivityThrowsIsLeftOutAndLogged(): void
    {
        $logger = new LoggerFake();
        $active = $this->activeParts([
            new RuntimePartFake('config'),
            new RuntimePartFake('gates', null, new \RuntimeException('no rules')),
        ], $logger)->forStore(1);

        self::assertSame(['config'], array_keys($active));
        self::assertCount(1, $logger->records);
        self::assertStringContainsString('"gates"', $logger->records[0]['message']);
    }

    public function testAPartWhoseSliceThrowsIsLeftOutAndLogged(): void
    {
        $logger = new LoggerFake();
        $active = $this->activeParts([
            new RuntimePartFake('gates', null, true, new \TypeError('broken')),
        ], $logger)->forStore(1);

        self::assertSame([], $active);
        self::assertStringContainsString('"gates"', $logger->records[0]['message']);
    }

    /**
     * @param array<array-key, mixed> $slice
     */
    #[DataProvider('notData')]
    public function testASliceThatIsNotPlainJsonDataIsRefused(array $slice): void
    {
        $logger = new LoggerFake();
        $active = $this->activeParts([new RuntimePartFake('gates', null, true, $slice)], $logger)->forStore(1);

        self::assertSame([], $active);
        self::assertStringContainsString('not plain JSON data', $logger->records[0]['message']);
    }

    /**
     * @return array<string, array{0: array<array-key, mixed>}>
     */
    public static function notData(): array
    {
        $deep = ['leaf'];
        for ($depth = 0; $depth < 32; ++$depth) {
            $deep = [$deep];
        }

        return [
            'an object' => [['when' => new \DateTimeImmutable('@0')]],
            'a serialisable object' => [['value' => new class implements \JsonSerializable {
                public function jsonSerialize(): int
                {
                    return 1;
                }
            }]],
            'infinity' => [['ratio' => INF]],
            'not a number' => [['ratio' => NAN]],
            'a string that is not UTF-8' => [['name' => "\xC3\x28"]],
            'a key that is not UTF-8' => [["\xC3\x28" => 1]],
            'a nested closure' => [['list' => [1, static fn (): int => 1]]],
            'deeper than the parser accepts' => [$deep],
        ];
    }

    public function testNestedPlainDataIsAccepted(): void
    {
        $slice = [
            'mode' => 'declared',
            'declared' => [['form_key', 'cookie', 'necessary'], ['_ga_*', 'cookie', 'statistics']],
            'ratio' => 0.25,
            'websiteId' => 1,
            'enabled' => false,
            'nothing' => null,
            'name' => 'Ünïcødé',
        ];

        $active = $this->activeParts([new RuntimePartFake('guard-cookie', null, true, $slice)], new LoggerFake())
            ->forStore(1);

        self::assertSame($slice, $active['guard-cookie']['slice']);
    }

    /**
     * @param list<RuntimePartFake> $parts
     * @param LoggerFake $logger
     * @return ActiveParts
     */
    private function activeParts(array $parts, LoggerFake $logger): ActiveParts
    {
        $items = [];
        foreach ($parts as $index => $part) {
            $items[$part->getCode()] = ['part' => $part, 'sortOrder' => $index];
        }

        return new ActiveParts(new PartPool($items), $logger);
    }
}
