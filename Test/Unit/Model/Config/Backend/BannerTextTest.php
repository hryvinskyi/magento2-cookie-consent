<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Backend;

use Hryvinskyi\CookieConsent\Model\Config\Backend\BannerText;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Framework\Exception\ValidatorException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A banner text is trimmed and counted in characters; control characters are refused, except a line break in a
 * text that may span lines; empty is valid
 */
class BannerTextTest extends TestCase
{
    use BackendModelCollaborators;

    /**
     * @return array<string, array{int, bool, mixed, string}>
     */
    public static function accepted(): array
    {
        return [
            'empty' => [120, false, '', ''],
            'nothing' => [120, false, null, ''],
            'trimmed' => [120, false, "  We use cookies \n", 'We use cookies'],
            'a title at its limit' => [120, false, str_repeat('a', 120), str_repeat('a', 120)],
            'a label at its limit in characters, not bytes' => [60, false, str_repeat('ä', 60), str_repeat('ä', 60)],
            'a message at its limit' => [1000, true, str_repeat('m', 1000), str_repeat('m', 1000)],
            'line breaks in a message' => [
                1000, true, "First line\r\nSecond\rThird\nFourth", "First line\nSecond\nThird\nFourth",
            ],
            'a non-Latin script' => [120, false, 'Ми використовуємо файли cookie', 'Ми використовуємо файли cookie'],
        ];
    }

    #[DataProvider('accepted')]
    public function testAnAcceptedTextIsStoredTrimmed(int $max, bool $multiline, mixed $value, string $stored): void
    {
        $model = $this->model($max, $multiline, $value);

        $model->beforeSave();

        self::assertSame($stored, $model->getValue());
    }

    /**
     * @return array<string, array{int, bool, mixed, string}>
     */
    public static function refused(): array
    {
        return [
            'a title one character too long' => [
                120, false, str_repeat('a', 121), '"Title" can be at most 120 characters long.',
            ],
            'a label one character too long' => [
                60, false, str_repeat('ä', 61), '"Title" can be at most 60 characters long.',
            ],
            'a message one character too long' => [
                1000, true, str_repeat('m', 1001), '"Title" can be at most 1000 characters long.',
            ],
            'a line break in a one-line text' => [
                120, false, "We use\ncookies", '"Title" must be one line without control characters.',
            ],
            'a tab in a one-line text' => [
                120, false, "We\tuse", '"Title" must be one line without control characters.',
            ],
            'a tab in a message' => [
                1000, true, "We\tuse", '"Title" may hold line breaks but no other control characters.',
            ],
            'a null byte in a message' => [
                1000, true, "We\0use", '"Title" may hold line breaks but no other control characters.',
            ],
            'a next-line control character in a message' => [
                1000, true, "We\u{0085}use", '"Title" may hold line breaks but no other control characters.',
            ],
            'not UTF-8' => [120, false, "caf\xE9", '"Title" must be text.'],
            'an array' => [120, false, ['a'], '"Title" must be text.'],
        ];
    }

    #[DataProvider('refused')]
    public function testARefusedTextNamesTheField(int $max, bool $multiline, mixed $value, string $message): void
    {
        $this->expectException(ValidatorException::class);
        $this->expectExceptionMessage($message);

        $this->model($max, $multiline, $value)->beforeSave();
    }

    public function testWithoutAFieldLabelTheRefusalNamesThePath(): void
    {
        $model = new BannerText(
            $this->context(),
            $this->registry(),
            new ScopeConfigFake(),
            $this->cacheTypes(),
            60,
            false,
            null,
            null,
            ['path' => 'hryvinskyi_cookie_consent/texts/accept']
        );
        $model->setValue(str_repeat('a', 61));

        $this->expectExceptionMessage('"hryvinskyi_cookie_consent/texts/accept" can be at most 60 characters long.');

        $model->beforeSave();
    }

    private function model(int $max, bool $multiline, mixed $value): BannerText
    {
        $model = new BannerText(
            $this->context(),
            $this->registry(),
            new ScopeConfigFake(),
            $this->cacheTypes(),
            $max,
            $multiline,
            null,
            null,
            ['field_config' => ['label' => 'Title']]
        );
        $model->setData('value', $value);

        return $model;
    }
}
