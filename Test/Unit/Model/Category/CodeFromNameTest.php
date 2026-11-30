<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Category;

use Hryvinskyi\CookieConsent\Model\Category\CodeFromName;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A new category's code is its name folded to lower-case ASCII, inside the code grammar, and unique among the taken
 * codes
 */
class CodeFromNameTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function names(): array
    {
        return [
            'plain words' => ['Social media', 'social_media'],
            'accents dropped' => ['Préférences élevées', 'preferences_elevees'],
            'letters spelled out' => ['Straße Ærø Łódź Þing', 'strasse_aero_lodz_thing'],
            'symbols become one underscore' => ['  Ads & -- partners!! ', 'ads_partners'],
            'a leading digit is prefixed' => ['3rd parties', 'category_3rd_parties'],
            'nothing but symbols' => ['¡¿ — !!', 'category'],
            'empty' => ['', 'category'],
            'cut to 32' => ['Recommendations based on recently viewed products', 'recommendations_based_on_recentl'],
            'no underscore left by the cut' => [
                'abcdefghijklmnopqrstuvwxyzabcde fgh',
                'abcdefghijklmnopqrstuvwxyzabcde',
            ],
            'non-latin script' => ['Статистика', 'category'],
        ];
    }

    #[DataProvider('names')]
    public function testFoldsTheNameIntoACode(string $name, string $code): void
    {
        self::assertSame($code, $this->codes()->derive($name, []));
    }

    public function testATakenCodeGetsTheFirstFreeSuffix(): void
    {
        self::assertSame('marketing_2', $this->codes()->derive('Marketing', ['marketing']));
        self::assertSame('marketing_3', $this->codes()->derive('Marketing', ['marketing', 'marketing_2']));
    }

    public function testTheBaseIsCutShorterSoTheSuffixFits(): void
    {
        $name = 'Recommendations based on recently viewed products';

        $code = $this->codes()->derive($name, ['recommendations_based_on_recentl']);

        self::assertSame('recommendations_based_on_recen_2', $code);
        self::assertSame(CodeFromName::MAX_LENGTH, strlen($code));
    }

    public function testEveryCodeIsInsideTheGrammar(): void
    {
        $grammar = new CategoryCodeGrammar();
        foreach (self::names() as [$name]) {
            self::assertTrue($grammar->isValid($this->codes()->derive($name, ['category', 'social_media'])), $name);
        }
    }

    private function codes(): CodeFromName
    {
        return new CodeFromName(new CategoryCodeGrammar());
    }
}
