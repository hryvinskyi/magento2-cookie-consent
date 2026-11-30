<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Backend;

use Hryvinskyi\CookieConsent\Model\Config\Backend\HexColour;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Framework\Exception\ValidatorException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The accent colour is `#` and six hexadecimal digits, stored in lower case, and nothing else
 */
class HexColourTest extends TestCase
{
    use BackendModelCollaborators;

    /**
     * @return array<string, array{string, string}>
     */
    public static function colours(): array
    {
        return [
            'lower case' => ['#8c4a2b', '#8c4a2b'],
            'upper case' => ['#8C4A2B', '#8c4a2b'],
            'black' => ['#000000', '#000000'],
            'white with whitespace' => [' #FFFFFF ', '#ffffff'],
        ];
    }

    #[DataProvider('colours')]
    public function testASixDigitColourIsStoredInLowerCase(string $value, string $stored): void
    {
        $model = $this->model($value);

        $model->beforeSave();

        self::assertSame($stored, $model->getValue());
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function refused(): array
    {
        return [
            'a name' => ['brown'],
            'shorthand' => ['#fff'],
            'seven digits' => ['#8c4a2b0'],
            'five digits' => ['#8c4a2'],
            'no hash' => ['8c4a2b'],
            'not hexadecimal' => ['#8c4a2g'],
            'with alpha' => ['#8c4a2bff'],
            'a function' => ['rgb(1,2,3)'],
            'a line break inside' => ["#8c4a\n2b"],
            'a trailing line break and more' => ["#8c4a2b\n;x"],
            'empty' => [''],
            'nothing' => [null],
        ];
    }

    #[DataProvider('refused')]
    public function testAnythingElseIsRefused(mixed $value): void
    {
        $this->expectException(ValidatorException::class);
        $this->expectExceptionMessage('Use a six-digit colour such as #8c4a2b.');

        $this->model($value)->beforeSave();
    }

    private function model(mixed $value): HexColour
    {
        $model = new HexColour($this->context(), $this->registry(), new ScopeConfigFake(), $this->cacheTypes());
        $model->setData('value', $value);

        return $model;
    }
}
