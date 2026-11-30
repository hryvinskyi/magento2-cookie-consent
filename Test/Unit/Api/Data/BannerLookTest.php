<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Api\Data;

use Hryvinskyi\CookieConsent\Api\Data\BannerLook;
use Hryvinskyi\CookieConsent\Api\Data\CornerShape;
use PHPUnit\Framework\TestCase;

/**
 * Each look has its own corner shape: soft for Ink, round for Contrast and Paper
 */
class BannerLookTest extends TestCase
{
    public function testEachLookHasItsOwnCornerShape(): void
    {
        self::assertSame(CornerShape::Soft, BannerLook::Ink->ownCorners());
        self::assertSame(CornerShape::Round, BannerLook::Contrast->ownCorners());
        self::assertSame(CornerShape::Round, BannerLook::Paper->ownCorners());
    }
}
