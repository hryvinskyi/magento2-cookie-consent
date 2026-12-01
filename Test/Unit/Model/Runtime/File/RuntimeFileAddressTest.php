<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\File;

use Hryvinskyi\CookieConsent\Model\Runtime\File\RuntimeFileAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An address loads the runtime file when its path ends, at a path segment, with the file's deployed path, plain or
 * minified; whatever comes before that segment, and the query string, do not matter
 */
class RuntimeFileAddressTest extends TestCase
{
    #[DataProvider('addresses')]
    public function testAnAddressLoadsTheRuntimeFileOnlyWhenItsPathEndsWithTheDeployedPath(
        string $address,
        bool $expected
    ): void {
        self::assertSame($expected, (new RuntimeFileAddress())->isAddress($address));
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function addresses(): array
    {
        $theme = '/static/frontend/Vendor/theme/en_US/';

        return [
            'the deployed path alone' => ['Hryvinskyi_CookieConsent/js/runtime.js', true],
            'the minified name' => [
                'https://shop.example' . $theme . 'Hryvinskyi_CookieConsent/js/runtime.min.js',
                true,
            ],
            'a prefix with the version segment, on another host' => [
                'https://cdn.example.net/static/version1794528000/frontend/Vendor/theme/de_DE/'
                    . 'Hryvinskyi_CookieConsent/js/runtime.js',
                true,
            ],
            'a query string' => ['https://shop.example' . $theme . 'Hryvinskyi_CookieConsent/js/runtime.js?v=17', true],
            'another file of the module' => [
                'https://shop.example' . $theme . 'Hryvinskyi_CookieConsent/js/runtime/main.js',
                false,
            ],
            'a directory that only ends in the module\'s name' => [
                'https://shop.example' . $theme . 'Other_Hryvinskyi_CookieConsent/js/runtime.js',
                false,
            ],
        ];
    }
}
