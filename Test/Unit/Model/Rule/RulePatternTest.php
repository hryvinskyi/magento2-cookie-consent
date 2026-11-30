<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Model\Rule\RulePattern;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleSyntaxPoolFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The rule pattern grammars, against the shared rule vectors
 */
class RulePatternTest extends TestCase
{
    #[DataProvider('validPatterns')]
    public function testAValidPatternIsAcceptedAndStoredInAFormItAcceptsAgain(string $target, string $value): void
    {
        $pattern = new RulePattern(new RuleSyntaxPoolFake(), RuleTarget::from($target), $value);
        $again = new RulePattern(new RuleSyntaxPoolFake(), RuleTarget::from($target), $pattern->getValue());

        self::assertSame($target, $pattern->getTarget()->value);
        self::assertSame(strlen($value), strlen($pattern->getValue()));
        self::assertSame($pattern->getValue(), $again->getValue());
    }

    #[DataProvider('invalidPatterns')]
    public function testAnInvalidPatternIsRefusedForItsReason(string $target, string $value, string $reason): void
    {
        try {
            new RulePattern(new RuleSyntaxPoolFake(), RuleTarget::from($target), $value);
        } catch (InvalidPatternException $exception) {
            self::assertSame(InvalidPatternReason::from($reason), $exception->getReason());
            return;
        }

        self::fail('The pattern was not refused; expected ' . $reason . '.');
    }

    #[DataProvider('normalized')]
    public function testOnlyTheHostOfAnAddressIsLowerCased(string $target, string $value, string $stored): void
    {
        $pattern = new RulePattern(new RuleSyntaxPoolFake(), RuleTarget::from($target), $value);

        self::assertSame($stored, $pattern->getValue());
    }

    public function testTheVectorsCoverEveryTargetAndEveryReason(): void
    {
        $vectors = Vectors::load('rule');
        $targets = [];
        foreach (Vectors::records($vectors, 'valid') as $case) {
            $targets[] = Vectors::string($case, 'target');
        }
        $reasons = [];
        foreach (Vectors::records($vectors, 'invalid') as $case) {
            $reasons[] = Vectors::string($case, 'reason');
        }

        foreach (RuleTarget::cases() as $target) {
            self::assertContains($target->value, $targets);
        }
        foreach (['empty', 'host', 'path', 'too_short', 'too_long', 'character'] as $reason) {
            self::assertContains($reason, $reasons);
        }
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function normalized(): array
    {
        return [
            'host and path' => ['script_src', 'Tracker.Example/Pixel/', 'tracker.example/Pixel/'],
            'wildcard host' => ['embed_src', '*.Video.EXAMPLE', '*.video.example'],
            'inline fragment' => ['script_inline', "TAGQ('config'", "TAGQ('config'"],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function validPatterns(): array
    {
        $cases = [];
        foreach (Vectors::records(Vectors::load('rule'), 'valid') as $index => $case) {
            $cases['valid #' . $index] = [Vectors::string($case, 'target'), Vectors::string($case, 'value')];
        }

        return $cases;
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function invalidPatterns(): array
    {
        $cases = [];
        foreach (Vectors::records(Vectors::load('rule'), 'invalid') as $index => $case) {
            $cases['invalid #' . $index] = [
                Vectors::string($case, 'target'),
                Vectors::string($case, 'value'),
                Vectors::string($case, 'reason'),
            ];
        }

        return $cases;
    }
}
