<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Gate;

use Hryvinskyi\CookieConsent\Model\Gate\SkipPathMatcher;
use Hryvinskyi\CookieConsent\Model\Gate\StoreSkipPaths;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Gate\Fake\HoldBackSettingsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Gate\Fake\StoreBasePathFake;
use PHPUnit\Framework\TestCase;

/**
 * A store's never-block lines are joined to its base path in their order; a store that lists none is not resolved
 */
class StoreSkipPathsTest extends TestCase
{
    public function testTheStoresLinesAreJoinedToItsBasePath(): void
    {
        $settings = new HoldBackSettingsFake(true, ['/checkout', '/customer/account/']);
        $base = new StoreBasePathFake('/shop/de/');

        self::assertSame(
            ['/shop/de/checkout', '/shop/de/customer/account/'],
            (new StoreSkipPaths($settings, $base, new SkipPathMatcher()))->forStore(3)
        );
        self::assertSame([['skipPaths', 3]], $settings->reads);
        self::assertSame([3], $base->asked);
    }

    public function testAStoreThatListsNoLineIsNotResolved(): void
    {
        $base = new StoreBasePathFake('/', true);

        self::assertSame(
            [],
            (new StoreSkipPaths(new HoldBackSettingsFake(), $base, new SkipPathMatcher()))->forStore(2)
        );
        self::assertSame([], $base->asked);
    }

    public function testAStoreThatCannotBeResolvedThrows(): void
    {
        $paths = new StoreSkipPaths(
            new HoldBackSettingsFake(true, ['/checkout']),
            new StoreBasePathFake('/', true),
            new SkipPathMatcher()
        );

        $this->expectException(\LogicException::class);

        $paths->forStore(7);
    }
}
