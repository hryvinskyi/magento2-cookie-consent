<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Config;

use Hryvinskyi\CookieConsent\Model\Config\SuggestionSettings;
use Hryvinskyi\CookieConsent\Model\Config\SuggestionSettingsRange;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ScopeConfigFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The advising run's bounds are read from the default scope and never trusted: a value outside its bounds reads as
 * the default
 */
class SuggestionSettingsTest extends TestCase
{
    public function testStoredValuesWithinTheirBoundsAreRead(): void
    {
        $settings = $this->settings(['run_limit' => ' 200 ', 'run_seconds' => 5]);

        self::assertSame(200, $settings->getRunLimit());
        self::assertSame(5, $settings->getRunSeconds());
    }

    public function testNothingStoredReadsAsTheDefaults(): void
    {
        $settings = $this->settings([]);

        self::assertSame(50, $settings->getRunLimit());
        self::assertSame(50, $settings->getRunSeconds());
    }

    /**
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    public static function outOfBounds(): array
    {
        return [
            'zero' => ['0', '4'],
            'above' => ['1001', '301'],
            'negative' => ['-5', '-5'],
            'fraction' => ['2.5', '10.5'],
            'words' => ['many', 'long'],
            'too many digits' => ['000001000', '0000000300'],
            'array' => [['1'], ['1']],
        ];
    }

    #[DataProvider('outOfBounds')]
    public function testAValueOutsideItsBoundsReadsAsTheDefault(mixed $limit, mixed $seconds): void
    {
        $settings = $this->settings(['run_limit' => $limit, 'run_seconds' => $seconds]);

        self::assertSame(50, $settings->getRunLimit());
        self::assertSame(50, $settings->getRunSeconds());
    }

    public function testTheBoundsAreTheRunsOwn(): void
    {
        $range = new SuggestionSettingsRange();

        self::assertSame([1, 1000], [
            $range->minimum(SuggestionSettingsRange::RUN_LIMIT),
            $range->maximum(SuggestionSettingsRange::RUN_LIMIT),
        ]);
        self::assertSame([5, 300], [
            $range->minimum(SuggestionSettingsRange::RUN_SECONDS),
            $range->maximum(SuggestionSettingsRange::RUN_SECONDS),
        ]);
        $this->expectException(\InvalidArgumentException::class);
        $range->default('cap');
    }

    public function testAutomaticDeclarationDefaultsAreTheStrictOnes(): void
    {
        $settings = $this->settings([]);

        self::assertFalse($settings->isAutoDeclare());
        self::assertSame(0.85, $settings->getThreshold());
        self::assertSame(2, $settings->getMinDays());
        self::assertSame(5, $settings->getRunCap());
        self::assertSame(20, $settings->getDayCap());
    }

    public function testAutomaticDeclarationSettingsWithinTheirBoundsAreRead(): void
    {
        $settings = $this->settings([
            'auto_declare' => ' 1 ',
            'threshold' => ' 0.5 ',
            'min_days' => '1',
            'run_cap' => '0',
            'day_cap' => 1000,
        ]);

        self::assertTrue($settings->isAutoDeclare());
        self::assertSame(0.5, $settings->getThreshold());
        self::assertSame(1, $settings->getMinDays());
        self::assertSame(0, $settings->getRunCap());
        self::assertSame(1000, $settings->getDayCap());
        self::assertSame(1.0, $this->settings(['threshold' => '1'])->getThreshold());
        self::assertSame(0.925, $this->settings(['threshold' => 0.925])->getThreshold());
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function notSwitchedOn(): array
    {
        return [
            'zero' => ['0'],
            'empty' => [''],
            'yes' => ['yes'],
            'two' => ['2'],
            'true as text' => ['true'],
            'array' => [['1']],
            'nothing' => [null],
        ];
    }

    #[DataProvider('notSwitchedOn')]
    public function testAutomaticDeclarationIsOnOnlyForAStoredOne(mixed $value): void
    {
        self::assertFalse($this->settings(['auto_declare' => $value])->isAutoDeclare());
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function thresholdsOutOfBounds(): array
    {
        return [
            'a tenth' => ['0.1'],
            'a tenth as a number' => [0.1],
            'just below a half' => ['0.499'],
            'above one' => ['1.001'],
            'two' => [2],
            'zero' => ['0'],
            'negative' => ['-0.9'],
            'four places' => ['0.8501'],
            'a comma' => ['0,9'],
            'words' => ['high'],
            'not a number' => [NAN],
            'infinite' => [INF],
            'array' => [['0.9']],
        ];
    }

    #[DataProvider('thresholdsOutOfBounds')]
    public function testAThresholdOutsideItsBoundsReadsAsTheDefaultNeverBelowAHalf(mixed $threshold): void
    {
        self::assertSame(0.85, $this->settings(['threshold' => $threshold])->getThreshold());
    }

    /**
     * @return array<string, array{0: string, 1: mixed, 2: int}>
     */
    public static function wholeNumbersOutOfBounds(): array
    {
        return [
            'no days' => ['min_days', '0', 2],
            'too many days' => ['min_days', '31', 2],
            'negative days' => ['min_days', '-1', 2],
            'a fraction of a day' => ['min_days', '1.5', 2],
            'a negative run cap' => ['run_cap', '-1', 5],
            'too high a run cap' => ['run_cap', '101', 5],
            'a run cap in words' => ['run_cap', 'five', 5],
            'a negative day cap' => ['day_cap', '-1', 20],
            'too high a day cap' => ['day_cap', '1001', 20],
            'a day cap as an array' => ['day_cap', ['20'], 20],
        ];
    }

    #[DataProvider('wholeNumbersOutOfBounds')]
    public function testAWholeNumberOutsideItsBoundsReadsAsTheDefault(string $field, mixed $value, int $default): void
    {
        $settings = $this->settings([$field => $value]);
        $read = [
            'min_days' => $settings->getMinDays(...),
            'run_cap' => $settings->getRunCap(...),
            'day_cap' => $settings->getDayCap(...),
        ];

        self::assertSame($default, $read[$field]());
    }

    public function testTheBoundsOfAutomaticDeclaration(): void
    {
        $range = new SuggestionSettingsRange();

        self::assertSame([1, 30], [
            $range->minimum(SuggestionSettingsRange::MIN_DAYS),
            $range->maximum(SuggestionSettingsRange::MIN_DAYS),
        ]);
        self::assertSame([0, 100], [
            $range->minimum(SuggestionSettingsRange::RUN_CAP),
            $range->maximum(SuggestionSettingsRange::RUN_CAP),
        ]);
        self::assertSame([0, 1000], [
            $range->minimum(SuggestionSettingsRange::DAY_CAP),
            $range->maximum(SuggestionSettingsRange::DAY_CAP),
        ]);
        self::assertSame(0.5, SuggestionSettingsRange::THRESHOLD_MIN);
    }

    /**
     * @param array<string, mixed> $values by field
     */
    private function settings(array $values): SuggestionSettings
    {
        $paths = [];
        foreach ($values as $field => $value) {
            $paths['hryvinskyi_cookie_consent/suggestions/' . $field] = $value;
        }

        return new SuggestionSettings(new ScopeConfigFake($paths), new SuggestionSettingsRange());
    }
}
