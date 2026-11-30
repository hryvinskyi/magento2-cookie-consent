<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Api\Data;

use Hryvinskyi\CookieConsent\Api\Data\RevisionCause;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidRevisionReason;
use PHPUnit\Framework\TestCase;

/**
 * The values of the revision's enums: the causes are stored in the history, the reasons are what callers word
 */
class RevisionEnumsTest extends TestCase
{
    public function testRevisionCauses(): void
    {
        self::assertSame(
            [
                'installed',
                'manual',
                'category_added',
                'category_removed',
                'category_activated',
                'category_deactivated',
                'categories_changed',
            ],
            array_map(static fn (RevisionCause $cause): string => $cause->value, RevisionCause::cases())
        );
    }

    public function testInvalidRevisionReasons(): void
    {
        self::assertSame(
            ['cause', 'detail', 'exhausted', 'unknown_revision'],
            array_map(
                static fn (InvalidRevisionReason $reason): string => $reason->value,
                InvalidRevisionReason::cases()
            )
        );
    }
}
