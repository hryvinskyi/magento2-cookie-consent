<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Locale;

use Hryvinskyi\CookieConsent\Model\Locale\LanguageNames;
use Magento\Framework\Locale\ResolverInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A locale's language is named in the reader's interface locale, and a language nobody can name keeps its code
 */
class LanguageNamesTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function names(): array
    {
        return [
            'German to an English reader' => ['en_US', 'de_DE', 'German'],
            'German to a German reader' => ['de_DE', 'de_DE', 'Deutsch'],
            'Austrian German is German' => ['en_US', 'de_AT', 'German'],
            'French to a Ukrainian reader' => ['uk_UA', 'fr_FR', 'французька'],
            'British English to an English reader' => ['en_US', 'en_GB', 'English'],
        ];
    }

    #[DataProvider('names')]
    public function testTheLanguageIsNamedInTheReadersLocale(string $reader, string $locale, string $name): void
    {
        self::assertSame($name, (new LanguageNames($this->resolver($reader)))->name($locale));
    }

    public function testALanguageWithoutANameKeepsItsCode(): void
    {
        self::assertSame('xq_ZZ', (new LanguageNames($this->resolver('en_US')))->name('xq_ZZ'));
    }

    private function resolver(string $locale): ResolverInterface
    {
        $resolver = $this->createStub(ResolverInterface::class);
        $resolver->method('getLocale')->willReturn($locale);

        return $resolver;
    }
}
