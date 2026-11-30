<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker;

use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerPattern;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The tracker pattern grammar and its matching, against the shared pattern vectors
 */
class TrackerPatternTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testAValidPatternIsKeptAsWritten(string $value): void
    {
        self::assertSame($value, (new TrackerPattern($value))->getValue());
    }

    #[DataProvider('invalidValues')]
    public function testAnInvalidPatternIsRefusedForItsReason(string $value, string $reason): void
    {
        try {
            new TrackerPattern($value);
        } catch (InvalidPatternException $exception) {
            self::assertSame(InvalidPatternReason::from($reason), $exception->getReason());
            return;
        }

        self::fail('The pattern was not refused; expected ' . $reason . '.');
    }

    #[DataProvider('matchCases')]
    public function testTheVectorMatchCase(string $pattern, string $name, bool $match): void
    {
        self::assertSame($match, (new TrackerPattern($pattern))->matches($name));
    }

    #[DataProvider('shapes')]
    public function testItDescribesItsLiterals(string $value, bool $exact, string $prefix, int $literalLength): void
    {
        $pattern = new TrackerPattern($value);

        self::assertSame($exact, $pattern->isExact());
        self::assertSame($prefix, $pattern->getLiteralPrefix());
        self::assertSame($literalLength, $pattern->getLiteralLength());
    }

    public function testTheVectorsCoverEnoughCases(): void
    {
        $vectors = Vectors::load('pattern');

        self::assertGreaterThanOrEqual(15, count(Vectors::strings($vectors, 'valid')));
        self::assertGreaterThanOrEqual(15, count(Vectors::records($vectors, 'invalid')));
        self::assertGreaterThanOrEqual(40, count(Vectors::records($vectors, 'matches')));
        self::assertGreaterThanOrEqual(12, count(Vectors::records($vectors, 'resolution')));
    }

    public function testTheVectorsNameEveryReasonATrackerPatternCanHave(): void
    {
        $reasons = array_map(
            static fn (array $case): string => Vectors::string($case, 'reason'),
            Vectors::records(Vectors::load('pattern'), 'invalid')
        );

        foreach (['empty', 'too_long', 'character', 'wildcards'] as $reason) {
            self::assertContains($reason, $reasons);
        }
    }

    /**
     * @return array<string, array{0: string, 1: bool, 2: string, 3: int}>
     */
    public static function shapes(): array
    {
        return [
            'exact' => ['_ga', true, '_ga', 3],
            'trailing wildcard' => ['_ga_*', false, '_ga_', 4],
            'only a wildcard' => ['*', false, '', 0],
            'leading wildcard' => ['*a*b', false, '', 2],
            'middle wildcard' => ['ABCD_*%40ExampleOrg', false, 'ABCD_', 18],
            'three wildcards' => ['x*y*z*', false, 'x', 3],
        ];
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function validValues(): array
    {
        $cases = [];
        foreach (Vectors::strings(Vectors::load('pattern'), 'valid') as $index => $value) {
            $cases['valid #' . $index] = [$value];
        }

        return $cases;
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function invalidValues(): array
    {
        $cases = [];
        foreach (Vectors::records(Vectors::load('pattern'), 'invalid') as $index => $case) {
            $cases['invalid #' . $index] = [Vectors::string($case, 'value'), Vectors::string($case, 'reason')];
        }

        return $cases;
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: bool}>
     */
    public static function matchCases(): array
    {
        $cases = [];
        foreach (Vectors::records(Vectors::load('pattern'), 'matches') as $index => $case) {
            $cases['match #' . $index] = [
                Vectors::string($case, 'pattern'),
                Vectors::string($case, 'name'),
                Vectors::bool($case, 'match'),
            ];
        }

        return $cases;
    }
}
