<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Consent;

use Hryvinskyi\CookieConsent\Model\Consent\ConsentIdGrammar;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A consent id is a lower-case UUID v4, the whole string and nothing around it
 */
class ConsentIdGrammarTest extends TestCase
{
    /**
     * @param string $id
     */
    #[DataProvider('valid')]
    public function testALowerCaseUuidV4IsAConsentId(string $id): void
    {
        self::assertTrue((new ConsentIdGrammar())->isValid($id));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function valid(): array
    {
        return [
            'variant 8' => ['3f2b8a5e-9c1d-4e7a-81f0-2d6c8e4a7b90'],
            'variant 9' => ['3f2b8a5e-9c1d-4e7a-91f0-2d6c8e4a7b90'],
            'variant a' => ['3f2b8a5e-9c1d-4e7a-a1f0-2d6c8e4a7b90'],
            'variant b' => ['3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90'],
        ];
    }

    /**
     * @param string $id
     */
    #[DataProvider('invalid')]
    public function testAnythingElseIsNot(string $id): void
    {
        self::assertFalse((new ConsentIdGrammar())->isValid($id));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalid(): array
    {
        return [
            'empty' => [''],
            'upper case' => ['3F2B8A5E-9C1D-4E7A-B1F0-2D6C8E4A7B90'],
            'version 1' => ['3f2b8a5e-9c1d-1e7a-b1f0-2d6c8e4a7b90'],
            'variant c' => ['3f2b8a5e-9c1d-4e7a-c1f0-2d6c8e4a7b90'],
            'no hyphens' => ['3f2b8a5e9c1d4e7ab1f02d6c8e4a7b90'],
            'a trailing line break' => ["3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90\n"],
            'a leading space' => [' 3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90'],
            'in braces' => ['{3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90}'],
            'one digit short' => ['3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b9'],
        ];
    }
}
