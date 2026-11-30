<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Model\Runtime\LibraryPart;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional\Fake\LibrarySliceFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional\Fake\UserPartFake;
use PHPUnit\Framework\TestCase;

/**
 * A library is active exactly when one of its users is, and its slice is its provider's
 */
class LibraryPartTest extends TestCase
{
    private const FILE_ID = 'Hryvinskyi_CookieConsent::js/runtime/pattern.js';

    public function testItCarriesTheCodeAndFileItIsDeclaredWith(): void
    {
        $library = new LibraryPart('pattern', self::FILE_ID, new LibrarySliceFake());

        self::assertSame('pattern', $library->getCode());
        self::assertSame(self::FILE_ID, $library->getFileId());
    }

    public function testWithoutUsersItIsInactive(): void
    {
        self::assertFalse((new LibraryPart('pattern', self::FILE_ID, new LibrarySliceFake()))->isActive(1));
    }

    public function testWithNoActiveUserItIsInactive(): void
    {
        $library = new LibraryPart('pattern', self::FILE_ID, new LibrarySliceFake(), [
            'sweep' => new UserPartFake('sweep', false),
            'observer' => new UserPartFake('observer', false),
        ]);

        self::assertFalse($library->isActive(1));
    }

    public function testWithOneActiveUserItIsActive(): void
    {
        $library = new LibraryPart('pattern', self::FILE_ID, new LibrarySliceFake(), [
            'sweep' => new UserPartFake('sweep', false),
            'observer' => new UserPartFake('observer', true),
        ]);

        self::assertTrue($library->isActive(1));
    }

    public function testAUserThatFailsCountsAsInactiveAndTheOthersStillDecide(): void
    {
        $failing = new UserPartFake('sweep', true, [], new \RuntimeException('The policy cannot be read.'));
        $active = new UserPartFake('observer', true);

        $library = new LibraryPart('pattern', self::FILE_ID, new LibrarySliceFake(), [$failing, $active]);
        $alone = new LibraryPart('pattern', self::FILE_ID, new LibrarySliceFake(), [$failing]);

        self::assertTrue($library->isActive(1));
        self::assertFalse($alone->isActive(1));
    }

    public function testItsSliceIsItsProvidersAndItsFailureIsThrown(): void
    {
        $slice = [['form_key', 'cookie', 'necessary']];

        self::assertSame($slice, (new LibraryPart('pattern', self::FILE_ID, new LibrarySliceFake($slice)))->config(2));

        $failing = new LibraryPart(
            'pattern',
            self::FILE_ID,
            new LibrarySliceFake([], new \RuntimeException('The tracker table cannot be read.'))
        );
        $this->expectException(\RuntimeException::class);
        $failing->config(2);
    }

    public function testAUserThatIsNotARuntimePartFailsWhenTheLibraryIsBuilt(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The user "sweep" of the runtime library "pattern" is not a');

        new LibraryPart('pattern', self::FILE_ID, new LibrarySliceFake(), ['sweep' => 'sweep']);
    }
}
