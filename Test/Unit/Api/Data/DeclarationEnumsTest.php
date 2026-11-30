<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Api\Data;

use Hryvinskyi\CookieConsent\Api\Data\GuardMode;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use PHPUnit\Framework\TestCase;

/**
 * The stored and transmitted values of the declaration's enums, which the storefront script and the database share
 */
class DeclarationEnumsTest extends TestCase
{
    public function testStorageKinds(): void
    {
        self::assertSame(
            ['cookie', 'local_storage', 'session_storage', 'indexed_db', 'pixel'],
            array_map(static fn (StorageKind $kind): string => $kind->value, StorageKind::cases())
        );
    }

    public function testRuleTargets(): void
    {
        self::assertSame(
            ['script_src', 'script_inline', 'embed_src'],
            array_map(static fn (RuleTarget $target): string => $target->value, RuleTarget::cases())
        );
    }

    public function testGuardModes(): void
    {
        self::assertSame(
            ['off', 'declared', 'strict'],
            array_map(static fn (GuardMode $mode): string => $mode->value, GuardMode::cases())
        );
    }
}
