<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Text;

use Hryvinskyi\CookieConsent\Model\Banner\StoreBannerTexts;
use Hryvinskyi\CookieConsent\Model\Text\BannerCoverageSource;
use Hryvinskyi\CookieConsent\Model\Text\OwnTextRule;
use Hryvinskyi\CookieConsent\Model\Text\OwnTexts;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Text\Fake\StoreLanguagesFake;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;

/**
 * The banner part counts the banner texts a store view shows in another language: a text it inherits from the
 * default scope is the default text, which is its own only in the default language; a text saved for it differs
 * from the default scope's and is its own; the built-in phrase is its own where its language translates it
 */
class BannerCoverageSourceTest extends TestCase
{
    private const GERMAN = 2;
    private const ENGLISH_STORE = 1;
    private const TEXTS = 10;

    public function testItsCodeIsBanner(): void
    {
        self::assertSame('banner', $this->source([], 'en_US', [])->code());
    }

    public function testEveryBuiltInPhraseTheGermanStoreViewDoesNotTranslateFallsBack(): void
    {
        self::assertSame(self::TEXTS, $this->source([], 'de_DE', [])->missing(self::GERMAN));
    }

    public function testBuiltInPhrasesTheGermanStoreViewTranslatesAreItsOwn(): void
    {
        self::assertSame(0, $this->source([], 'de_DE', $this->german())->missing(self::GERMAN));
    }

    public function testATextSavedAtTheDefaultScopeAndInheritedIsTheDefaultTextSoItFallsBackInAnotherLanguage(): void
    {
        $saved = [StoreBannerTexts::XML_PATH_TITLE => ['default' => 'We use cookies!']];

        self::assertSame(1, $this->source($saved, 'de_DE', $this->german())->missing(self::GERMAN));
        self::assertSame(
            0,
            $this->source($saved, 'en_US', [])->missing(self::ENGLISH_STORE),
            'Its language is the default one.'
        );
    }

    public function testATextSavedForTheStoreViewDiffersFromTheDefaultAndIsItsOwn(): void
    {
        $title = ['default' => 'We use cookies!', 'store' => [2 => 'Wir nutzen Cookies']];
        $saved = [StoreBannerTexts::XML_PATH_TITLE => $title];

        self::assertSame(0, $this->source($saved, 'de_DE', $this->german())->missing(self::GERMAN));
    }

    /**
     * What the German storefront words each built-in phrase as
     *
     * @return list<string>
     */
    private function german(): array
    {
        return array_map(
            static fn (string $phrase): string => 'de ' . $phrase,
            array_values(StoreBannerTexts::PHRASES)
        );
    }

    /**
     * The configuration as it answers for the default scope and for a store view, which inherits the default
     *
     * @param array<string, array{default?: string, store?: array<int, string>}> $saved
     * @return ScopeConfigInterface
     */
    private function config(array $saved): ScopeConfigInterface
    {
        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('getValue')->willReturnCallback(
            static function (string $path, string $scopeType = 'default', mixed $scopeCode = null) use ($saved) {
                $values = $saved[$path] ?? [];
                $store = is_int($scopeCode) ? ($values['store'][$scopeCode] ?? null) : null;

                return $scopeType === 'default' ? ($values['default'] ?? null) : ($store ?? $values['default'] ?? null);
            }
        );

        return $config;
    }

    /**
     * @param array<string, array{default?: string, store?: array<int, string>}> $saved
     * @param string $locale the store view's locale
     * @param list<string> $translations what the store view's storefront words each built-in phrase as, in order
     */
    private function source(array $saved, string $locale, array $translations): BannerCoverageSource
    {
        $config = $this->config($saved);
        $phrases = array_values(StoreBannerTexts::PHRASES);
        $translator = new class ($phrases, $translations) extends PhraseTranslatorFake {
            /**
             * @param list<string> $phrases
             * @param list<string> $translations
             */
            public function __construct(private readonly array $phrases, private readonly array $translations)
            {
            }

            public function inStore(int $storeId, array $phrases): array
            {
                $wording = [];
                foreach ($phrases as $phrase) {
                    $index = array_search($phrase, $this->phrases, true);
                    $wording[$phrase] = is_int($index) ? ($this->translations[$index] ?? $phrase) : $phrase;
                }

                return $wording;
            }
        };

        return new BannerCoverageSource(
            $config,
            new OwnTexts(
                new OwnTextRule(),
                new StoreLanguagesFake([self::ENGLISH_STORE => 'en_US', self::GERMAN => $locale]),
                $translator
            )
        );
    }
}
