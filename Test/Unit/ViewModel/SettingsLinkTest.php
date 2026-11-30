<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel;

use Hryvinskyi\CookieConsent\ViewModel\SettingsLink;
use Magento\Framework\Escaper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The view model of the cookie settings link widget words an empty label as the phrase, and keeps an address only
 * when it is one a visitor without script can safely follow
 */
class SettingsLinkTest extends TestCase
{
    public function testTheLabelIsWhatTheMerchantWroteTrimmed(): void
    {
        self::assertSame('Manage cookies', $this->viewModel()->label("  Manage cookies \n"));
    }

    public function testAnEmptyLabelIsThePhrase(): void
    {
        self::assertSame('Cookie settings', $this->viewModel()->label(''));
        self::assertSame('Cookie settings', $this->viewModel()->label(" \t "));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function addresses(): array
    {
        return [
            'an https address' => ['https://shop.example/privacy?a=1&b=2', 'https://shop.example/privacy?a=1&b=2'],
            'an http address' => ['http://shop.example/privacy', 'http://shop.example/privacy'],
            'upper-case scheme' => ['HTTPS://shop.example/privacy', 'HTTPS://shop.example/privacy'],
            'a path on the shop' => ['/privacy-policy', '/privacy-policy'],
            'the shop\'s root' => ['/', '/'],
            'trimmed' => ["  /privacy-policy\n", '/privacy-policy'],
            'a script address' => ['javascript:alert(1)', ''],
            'a data address' => ['data:text/html,<b>x</b>', ''],
            'protocol-relative' => ['//elsewhere.example/privacy', ''],
            'no host' => ['https:///privacy', ''],
            'a relative path' => ['privacy', ''],
            'a space inside' => ['/privacy policy', ''],
            'empty' => ['', ''],
            'only spaces' => ['   ', ''],
        ];
    }

    #[DataProvider('addresses')]
    public function testAnAddressIsKeptOnlyWhenAVisitorCanFollowItSafely(string $given, string $kept): void
    {
        self::assertSame($kept, $this->viewModel()->address($given));
    }

    public function testTheTemplateGetsTheEscaperItWasGiven(): void
    {
        $escaper = new Escaper();

        self::assertSame($escaper, (new SettingsLink($escaper))->escaper());
    }

    private function viewModel(): SettingsLink
    {
        return new SettingsLink(new Escaper());
    }
}
