<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config\Backend;

use Hryvinskyi\CookieConsent\Model\Config\Backend\StackingLevel;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use Magento\Framework\Exception\ValidatorException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The stacking level is a whole number from 0 to 2 147 483 647, stored without leading zeros
 */
class StackingLevelTest extends TestCase
{
    use BackendModelCollaborators;

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function levels(): array
    {
        return [
            'zero' => ['0', '0'],
            'the default' => ['900', '900'],
            'the highest' => ['2147483647', '2147483647'],
            'leading zeros' => ['000900', '900'],
            'surrounding whitespace' => [' 42 ', '42'],
            'an integer' => [7, '7'],
        ];
    }

    #[DataProvider('levels')]
    public function testAWholeNumberInRangeIsStored(mixed $value, string $stored): void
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
            'one above the highest' => ['2147483648'],
            'far above' => ['99999999999999999999'],
            'negative' => ['-1'],
            'a sign' => ['+5'],
            'a fraction' => ['9.5'],
            'words' => ['high'],
            'a unit' => ['900px'],
            'empty' => [''],
            'nothing' => [null],
        ];
    }

    #[DataProvider('refused')]
    public function testAnythingElseIsRefused(mixed $value): void
    {
        $this->expectException(ValidatorException::class);
        $this->expectExceptionMessage('Enter a whole number.');

        $this->model($value)->beforeSave();
    }

    private function model(mixed $value): StackingLevel
    {
        $model = new StackingLevel($this->context(), $this->registry(), new ScopeConfigFake(), $this->cacheTypes());
        $model->setData('value', $value);

        return $model;
    }
}
