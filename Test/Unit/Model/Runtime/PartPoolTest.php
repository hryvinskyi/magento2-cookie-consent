<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime;

use Hryvinskyi\CookieConsent\Model\Runtime\Part;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPool;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake\RuntimePartFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The pool orders parts by sort order, then code, and refuses every malformed declaration, naming the item
 */
class PartPoolTest extends TestCase
{
    public function testPartsAreOrderedBySortOrderThenByCode(): void
    {
        $pool = new PartPool([
            'kernel' => ['part' => new RuntimePartFake('kernel'), 'sortOrder' => 100],
            'zeta' => ['part' => new RuntimePartFake('zeta'), 'sortOrder' => '20'],
            'config' => ['part' => new RuntimePartFake('config'), 'sortOrder' => 10],
            'alpha' => ['part' => new RuntimePartFake('alpha'), 'sortOrder' => 20],
        ]);

        self::assertSame(['config', 'alpha', 'zeta', 'kernel'], array_keys($pool->parts()));
    }

    public function testTheReadyPartIsAlwaysActiveWithAnEmptySlice(): void
    {
        $part = new Part('cookie-jar', 'Hryvinskyi_CookieConsent::js/runtime/cookie-jar.js');
        $pool = new PartPool(['jar' => ['part' => $part, 'sortOrder' => 60]]);

        self::assertSame(['cookie-jar' => $part], $pool->parts());
        self::assertTrue($part->isActive(3));
        self::assertSame([], $part->config(3));
    }

    public function testAnEmptyPoolHasNoParts(): void
    {
        self::assertSame([], (new PartPool())->parts());
    }

    public function testADuplicateCodeIsRefusedNamingTheItem(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"second"');

        new PartPool([
            'first' => ['part' => new RuntimePartFake('signals'), 'sortOrder' => 10],
            'second' => ['part' => new RuntimePartFake('signals'), 'sortOrder' => 20],
        ]);
    }

    #[DataProvider('badCodes')]
    public function testACodeOutsideTheGrammarIsRefusedNamingTheItem(string $code): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"broken"');

        new PartPool([
            'broken' => [
                'part' => new RuntimePartFake($code, 'Hryvinskyi_CookieConsent::js/runtime/' . $code . '.js'),
                'sortOrder' => 10,
            ],
        ]);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function badCodes(): array
    {
        return [
            'empty' => [''],
            'upper case' => ['Signals'],
            'leading digit' => ['1signals'],
            'leading dash' => ['-signals'],
            'a dot' => ['signal.vendor'],
            'too long' => [str_repeat('a', 65)],
            'the composition root' => ['main'],
        ];
    }

    #[DataProvider('mismatchedFiles')]
    public function testAFileThatIsNotNamedAfterTheCodeIsRefusedNamingTheItem(string $fileId): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"misnamed"');

        new PartPool(['misnamed' => ['part' => new RuntimePartFake('signals', $fileId), 'sortOrder' => 10]]);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function mismatchedFiles(): array
    {
        return [
            'another base name' => ['Hryvinskyi_CookieConsent::js/runtime/signal.js'],
            'not a script' => ['Hryvinskyi_CookieConsent::js/runtime/signals.css'],
            'no module' => ['js/runtime/signals.js'],
            'a minified name' => ['Hryvinskyi_CookieConsent::js/runtime/signals.min.js'],
        ];
    }

    public function testAPartOfAnotherModuleUnderItsOwnPathIsAccepted(): void
    {
        $part = new RuntimePartFake('signal-vendor', 'Acme_Consent::js/runtime/signal-vendor.js');

        $pool = new PartPool(['v' => ['part' => $part, 'sortOrder' => 5]]);

        self::assertSame(['signal-vendor' => $part], $pool->parts());
    }

    /**
     * @param array<array-key, mixed> $item
     */
    #[DataProvider('malformedItems')]
    public function testAnItemThatIsNotADeclarationIsRefusedNamingTheItem(array $item): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"odd"');

        new PartPool(['odd' => $item]);
    }

    /**
     * @return array<string, array{0: array<array-key, mixed>}>
     */
    public static function malformedItems(): array
    {
        return [
            'no part' => [['sortOrder' => 10]],
            'not a part' => [['part' => new \stdClass(), 'sortOrder' => 10]],
            'no sort order' => [['part' => new RuntimePartFake('signals')]],
            'a fractional sort order' => [['part' => new RuntimePartFake('signals'), 'sortOrder' => '1.5']],
            'a word for a sort order' => [['part' => new RuntimePartFake('signals'), 'sortOrder' => 'last']],
        ];
    }
}
