<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Snapshot;

use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Snapshot\SectionPool;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\SnapshotSectionFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Sections are keyed by their own code; a malformed or repeated code fails when the pool is built
 */
class SectionPoolTest extends TestCase
{
    public function testSectionsAreKeyedByTheirOwnCode(): void
    {
        $policy = new SnapshotSectionFake('policy');
        $declaration = new SnapshotSectionFake('declaration');

        $pool = new SectionPool(new CategoryCodeGrammar(), ['first' => $policy, 'second' => $declaration]);

        self::assertSame(['policy' => $policy, 'declaration' => $declaration], $pool->sections());
    }

    public function testTwoSectionsWithOneCodeFailWhenThePoolIsBuilt(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"policy"');

        new SectionPool(
            new CategoryCodeGrammar(),
            ['policy' => new SnapshotSectionFake('policy'), 'other' => new SnapshotSectionFake('policy')]
        );
    }

    #[DataProvider('malformed')]
    public function testACodeOutsideTheGrammarFailsWhenThePoolIsBuilt(string $code): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"broken"');

        new SectionPool(new CategoryCodeGrammar(), ['broken' => new SnapshotSectionFake($code)]);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function malformed(): array
    {
        return [
            'empty' => [''],
            'upper case' => ['Policy'],
            'a leading digit' => ['1policy'],
            'a hyphen' => ['cookie-policy'],
            'too long' => [str_repeat('a', 33)],
        ];
    }
}
