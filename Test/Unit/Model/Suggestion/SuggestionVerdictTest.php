<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionVerdict;
use Hryvinskyi\CookieConsent\Model\Suggestion\WaitReason;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\Observations;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake\SuggestionFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A verdict is valid by construction: a declaration carries its suggestion, a wait its reason, a close neither
 */
class SuggestionVerdictTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: WaitReason|null, 2: bool}>
     */
    public static function invalid(): array
    {
        return [
            'declare without a suggestion' => ['declare', null, false],
            'declare with a reason' => ['declare', WaitReason::Barred, true],
            'wait without a reason' => ['wait', null, false],
            'wait with a suggestion' => ['wait', WaitReason::Barred, true],
            'close with a reason' => ['close', WaitReason::Barred, false],
            'close with a suggestion' => ['close', null, true],
            'an unknown kind' => ['postpone', null, false],
        ];
    }

    #[DataProvider('invalid')]
    public function testAVerdictOutsideItsShapeIsRefused(string $kind, ?WaitReason $reason, bool $withSuggestion): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SuggestionVerdict($kind, $reason, $withSuggestion ? $this->suggestion() : null);
    }

    public function testEachVerdictReadsAsOneCode(): void
    {
        self::assertSame('declare', (new SuggestionVerdict('declare', null, $this->suggestion()))->getCode());
        self::assertSame('close', (new SuggestionVerdict('close'))->getCode());
        self::assertSame('too_few_days', (new SuggestionVerdict('wait', WaitReason::TooFewDays))->getCode());
    }

    private function suggestion(): SuggestionInterface
    {
        return (new SuggestionFactoryFake())->create(
            Observations::observation(1, '_vx'),
            'model',
            'statistics',
            '_vx',
            0.9,
            true
        );
    }
}
