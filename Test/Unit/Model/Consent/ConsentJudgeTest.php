<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Consent;

use Hryvinskyi\CookieConsent\Model\Consent\ConsentJudge;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentStateFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * How a consent state applies under a policy, against the shared judgement vectors
 */
class ConsentJudgeTest extends TestCase
{
    /**
     * @param array<mixed> $policy
     * @param array<mixed> $case
     */
    #[DataProvider('cases')]
    public function testTheVectorCase(array $policy, array $case): void
    {
        $states = new ConsentStateFactoryFake();
        $built = Vectors::policy($policy, new PolicyFactoryFake(), new PolicyCategoryFactoryFake());
        $stateData = $case['state'] ?? null;
        $state = $stateData === null
            ? $states->undecided()
            : Vectors::state(Vectors::map($stateData, 'state'), $states);

        $consent = (new ConsentJudge(new ConsentFactoryFake()))->judge(
            $built,
            $state,
            Vectors::int($case, 'now'),
            Vectors::bool($case, 'privacySignal')
        );

        $allowed = Vectors::strings($case, 'allowed');
        self::assertSame(Vectors::bool($case, 'decided'), $consent->isDecided());
        self::assertSame($allowed, $consent->getAllowedCodes());
        foreach ($built->getCodes() as $code) {
            self::assertSame(in_array($code, $allowed, true), $consent->allows($code), $code);
        }
        self::assertTrue($consent->allows($built->getEssentialCode()), 'The essential code is always allowed.');
        self::assertFalse($consent->allows('advertising'), 'A code the policy does not hold is never allowed.');

        if ($consent->isDecided()) {
            self::assertSame($state->getId(), $consent->getId());
            self::assertSame($state->getMethod(), $consent->getMethod());
            self::assertSame($state->getDecidedAt(), $consent->getDecidedAt());
            return;
        }

        self::assertNull($consent->getId(), 'An undecided consent has no id, whatever the cookie said.');
        self::assertNull($consent->getMethod());
        self::assertNull($consent->getDecidedAt());
    }

    /**
     * @return array<string, array{0: array<mixed>, 1: array<mixed>}>
     */
    public static function cases(): array
    {
        $vectors = Vectors::load('judgement');
        $policies = Vectors::map($vectors['policies'] ?? null, 'policies');
        $cases = [];
        foreach (Vectors::records($vectors, 'cases') as $index => $case) {
            $name = Vectors::string($case, 'policy');
            $cases['case #' . $index] = [Vectors::map($policies[$name] ?? null, $name), $case];
        }

        return $cases;
    }
}
