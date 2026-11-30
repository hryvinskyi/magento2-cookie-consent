<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Plugin;

use Hryvinskyi\CookieConsent\Plugin\CookieWriteGuard;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake\CookieGuardFake;
use Magento\Framework\Stdlib\Cookie\PublicCookieMetadata;
use Magento\Framework\Stdlib\CookieManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * The plugin proceeds exactly when the guard allows the name, and hands the cookie manager every argument as given
 */
class CookieWriteGuardTest extends TestCase
{
    /**
     * @var list<list<mixed>>
     */
    private array $proceeded = [];

    public function testAnAllowedCookieIsWrittenWithEveryArgumentUnchanged(): void
    {
        $guard = new CookieGuardFake(['form_key']);
        $metadata = new PublicCookieMetadata(['path' => '/', 'duration' => 3600]);

        (new CookieWriteGuard($guard))->aroundSetPublicCookie(
            $this->createStub(CookieManagerInterface::class),
            $this->proceed(...),
            'form_key',
            'a1b2 c3;=',
            $metadata
        );

        self::assertCount(1, $this->proceeded);
        self::assertSame('form_key', $this->proceeded[0][0]);
        self::assertSame('a1b2 c3;=', $this->proceeded[0][1]);
        self::assertSame($metadata, $this->proceeded[0][2], 'The very metadata object, not a copy.');
        self::assertSame(['form_key'], $guard->asked);
    }

    public function testAnAllowedCookieWithoutMetadataReachesTheManagerWithoutMetadata(): void
    {
        (new CookieWriteGuard(new CookieGuardFake(['form_key'])))->aroundSetPublicCookie(
            $this->createStub(CookieManagerInterface::class),
            $this->proceed(...),
            'form_key',
            'value'
        );

        self::assertSame([['form_key', 'value', null]], $this->proceeded);
    }

    public function testARefusedCookieIsNotWritten(): void
    {
        $guard = new CookieGuardFake([]);

        (new CookieWriteGuard($guard))->aroundSetPublicCookie(
            $this->createStub(CookieManagerInterface::class),
            $this->proceed(...),
            '_fbp',
            'fb.1',
            new PublicCookieMetadata()
        );

        self::assertSame([], $this->proceeded);
        self::assertSame(['_fbp'], $guard->asked);
    }

    public function testEachWriteIsDecidedOnItsOwn(): void
    {
        $guard = new CookieGuardFake(['form_key']);
        $plugin = new CookieWriteGuard($guard);
        $manager = $this->createStub(CookieManagerInterface::class);

        $plugin->aroundSetPublicCookie($manager, $this->proceed(...), '_fbp', '1');
        $plugin->aroundSetPublicCookie($manager, $this->proceed(...), 'form_key', '2');
        $plugin->aroundSetPublicCookie($manager, $this->proceed(...), '_fbp', '3');

        self::assertSame(['_fbp', 'form_key', '_fbp'], $guard->asked);
        self::assertSame([['form_key', '2', null]], $this->proceeded);
    }

    private function proceed(mixed ...$arguments): void
    {
        $this->proceeded[] = array_values($arguments);
    }
}
