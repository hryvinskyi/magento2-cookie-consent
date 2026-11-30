<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\ActiveParts;
use Hryvinskyi\CookieConsent\Model\Runtime\LibraryPart;
use Hryvinskyi\CookieConsent\Model\Runtime\Optional\LibraryUser;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPool;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional\Fake\LibrarySliceFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional\Fake\UserPartFake;
use PHPUnit\Framework\TestCase;

/**
 * Through the real parts pool and active set: a user is never on the page without its library, a library never
 * without a user, and a library whose slice cannot be built takes its users out with it
 */
class LibraryUserTest extends TestCase
{
    private const SLICE = [['form_key', 'cookie', 'necessary'], ['stats_*', 'cookie', 'statistics']];

    public function testTheWrappedPartKeepsItsCodeFileAndSlice(): void
    {
        $part = new UserPartFake('observer', true, ['sample' => 10]);
        $user = new LibraryUser($part, $this->library(new LibrarySliceFake(self::SLICE), [$part]));

        self::assertSame('observer', $user->getCode());
        self::assertSame('Hryvinskyi_CookieConsent::js/runtime/observer.js', $user->getFileId());
        self::assertSame(['sample' => 10], $user->config(1));
    }

    public function testAnActiveUserIsPrintedWithItsLibraryBeforeIt(): void
    {
        $sweep = new UserPartFake('sweep');

        $active = $this->activeSet(new LibrarySliceFake(self::SLICE), ['sweep' => $sweep]);

        self::assertSame(['pattern', 'sweep'], array_keys($active['parts']));
        self::assertSame(self::SLICE, $active['parts']['pattern']);
        self::assertSame([], $active['parts']['sweep']);
        self::assertSame([], $active['logged']);
    }

    public function testWithNoActiveUserNeitherTheLibraryNorAUserIsPrinted(): void
    {
        $slice = new LibrarySliceFake(self::SLICE);

        $active = $this->activeSet($slice, ['sweep' => new UserPartFake('sweep', false)]);

        self::assertSame([], array_keys($active['parts']));
        self::assertSame(0, $slice->builds, 'No slice is built for a page that does not carry the library.');
    }

    public function testOnlyTheActiveUsersArePrintedWithTheLibrary(): void
    {
        $active = $this->activeSet(new LibrarySliceFake(self::SLICE), [
            'sweep' => new UserPartFake('sweep', false),
            'observer' => new UserPartFake('observer', true),
        ]);

        self::assertSame(['pattern', 'observer'], array_keys($active['parts']));
    }

    public function testALibraryWhoseSliceCannotBeBuiltTakesItsUsersOut(): void
    {
        $failure = new \RuntimeException('The tracker table cannot be read.');

        $active = $this->activeSet(new LibrarySliceFake([], $failure), [
            'sweep' => new UserPartFake('sweep'),
            'observer' => new UserPartFake('observer'),
        ]);

        self::assertSame([], array_keys($active['parts']));
        self::assertSame(
            [
                'The consent runtime part "pattern" failed and is left out of the page.',
                'The consent runtime part "sweep" failed and is left out of the page.',
                'The consent runtime part "observer" failed and is left out of the page.',
            ],
            $active['logged']
        );
    }

    public function testAUserThatFailsIsLeftOutAndLoggedWhileTheOthersKeepTheLibrary(): void
    {
        $active = $this->activeSet(new LibrarySliceFake(self::SLICE), [
            'sweep' => new UserPartFake('sweep', true, [], new \RuntimeException('The policy cannot be read.')),
            'observer' => new UserPartFake('observer'),
        ]);

        self::assertSame(['pattern', 'observer'], array_keys($active['parts']));
        self::assertSame(
            ['The consent runtime part "sweep" failed and is left out of the page.'],
            $active['logged']
        );
    }

    public function testAPartThatIsNotAmongTheLibrarysUsersIsNotPrintedThroughIt(): void
    {
        $slice = new LibrarySliceFake(self::SLICE);
        $library = $this->library($slice, []);

        self::assertFalse((new LibraryUser(new UserPartFake('observer'), $library))->isActive(1));
        self::assertSame(0, $slice->builds);
    }

    /**
     * The active set of a pool holding the library and each user wrapped, the library sorted first
     *
     * @param LibrarySliceFake $slice
     * @param array<string, UserPartFake> $users
     * @return array{parts: array<string, array<array-key, mixed>>, logged: list<string>}
     */
    private function activeSet(LibrarySliceFake $slice, array $users): array
    {
        $library = $this->library($slice, $users);
        $items = ['pattern' => ['part' => $library, 'sortOrder' => 200]];
        $order = 210;
        foreach ($users as $code => $user) {
            $items[$code] = ['part' => new LibraryUser($user, $library), 'sortOrder' => $order];
            $order += 10;
        }
        $logger = new LoggerFake();

        $parts = [];
        foreach ((new ActiveParts(new PartPool($items), $logger))->forStore(1) as $code => $entry) {
            $parts[$code] = $entry['slice'];
        }

        return [
            'parts' => $parts,
            'logged' => array_map(static fn (array $record): string => $record['message'], $logger->records),
        ];
    }

    /**
     * @param LibrarySliceFake $slice
     * @param array<array-key, RuntimePartInterface> $users
     * @return LibraryPart
     */
    private function library(LibrarySliceFake $slice, array $users): LibraryPart
    {
        return new LibraryPart('pattern', 'Hryvinskyi_CookieConsent::js/runtime/pattern.js', $slice, $users);
    }
}
