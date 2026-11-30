<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config;

use Hryvinskyi\CookieConsent\Model\Config\TextLanguageSettings;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Whether a store view keeps the Default texts is its own flag, read for that store view, and off unless set
 */
class TextLanguageSettingsTest extends TestCase
{
    /**
     * @return array<string, array{0: mixed, 1: bool}>
     */
    public static function flags(): array
    {
        return [
            'set' => ['1', true],
            'cleared' => ['0', false],
            'never stored' => [null, false],
        ];
    }

    #[DataProvider('flags')]
    public function testTheFlagIsReadForTheStoreView(mixed $stored, bool $keeps): void
    {
        $config = new ScopeConfigFake(['hryvinskyi_cookie_consent/texts/keep_default_texts' => $stored]);

        self::assertSame($keeps, (new TextLanguageSettings($config))->keepsDefaultTexts(3));
        self::assertSame(
            [['hryvinskyi_cookie_consent/texts/keep_default_texts', ScopeInterface::SCOPE_STORE, 3]],
            $config->reads
        );
    }
}
