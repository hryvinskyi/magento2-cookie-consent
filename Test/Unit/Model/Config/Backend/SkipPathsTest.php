<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Backend;

use Hryvinskyi\CookieConsent\Model\Config\Backend\SkipPaths;
use Hryvinskyi\CookieConsent\Model\Config\SkipPathRules;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Framework\Exception\ValidatorException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The never-block pages are stored one trimmed, distinct page path per line, and a line that is not a page path,
 * or too many paths, is refused
 */
class SkipPathsTest extends TestCase
{
    use BackendModelCollaborators;

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function accepted(): array
    {
        $fifty = implode("\n", array_map(static fn (int $i): string => '/page-' . $i, range(1, 50)));

        return [
            'empty' => ['', ''],
            'nothing' => [null, ''],
            'one path' => ['/checkout', '/checkout'],
            'trimmed, blank lines dropped' => [
                "  /checkout  \n\n\t\n /customer/account/login \n",
                "/checkout\n/customer/account/login",
            ],
            'any line break' => ["/a\r\n/b\r/c", "/a\n/b\n/c"],
            'duplicates removed, the first kept' => ["/b\n/a\n/b", "/b\n/a"],
            'the root' => ['/', '/'],
            'a path at its limit' => ['/' . str_repeat('a', 254), '/' . str_repeat('a', 254)],
            'a path at its limit in characters' => ['/' . str_repeat('ä', 254), '/' . str_repeat('ä', 254)],
            'fifty paths' => [$fifty, $fifty],
            'fifty paths and a duplicate' => [$fifty . "\n/page-1", $fifty],
        ];
    }

    #[DataProvider('accepted')]
    public function testTheListIsStoredNormalised(mixed $value, string $stored): void
    {
        $model = $this->model($value);

        $model->beforeSave();

        self::assertSame($stored, $model->getValue());
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function refused(): array
    {
        return [
            'no slash' => [
                "/checkout\ncheckout",
                'Line 2 of the pages where nothing is held back must start with /.',
            ],
            'a full address' => [
                'https://shop.example/checkout',
                'Line 1 of the pages where nothing is held back must start with /.',
            ],
            'a query' => [
                "\n/checkout?step=1",
                'Line 2 of the pages where nothing is held back may hold no ?, # or space.',
            ],
            'a fragment' => [
                '/checkout#payment',
                'Line 1 of the pages where nothing is held back may hold no ?, # or space.',
            ],
            'a space inside' => [
                '/check out',
                'Line 1 of the pages where nothing is held back may hold no ?, # or space.',
            ],
            'a control character' => [
                "/check\0out",
                'Line 1 of the pages where nothing is held back may hold no ?, # or space.',
            ],
            'one character too long' => [
                '/' . str_repeat('a', 255),
                'Line 1 of the pages where nothing is held back is longer than 255 characters.',
            ],
            'fifty-one paths' => [
                implode("\n", array_map(static fn (int $i): string => '/page-' . $i, range(1, 51))),
                'List at most 50 pages where nothing is held back.',
            ],
        ];
    }

    #[DataProvider('refused')]
    public function testARefusedListSaysWhy(mixed $value, string $message): void
    {
        $this->expectException(ValidatorException::class);
        $this->expectExceptionMessage($message);

        $this->model($value)->beforeSave();
    }

    private function model(mixed $value): SkipPaths
    {
        $model = new SkipPaths(
            $this->context(),
            $this->registry(),
            new ScopeConfigFake(),
            $this->cacheTypes(),
            new SkipPathRules()
        );
        $model->setData('value', $value);

        return $model;
    }
}
