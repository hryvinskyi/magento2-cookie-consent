<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Consent;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidDecisionReason;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Consent\DecisionPolicy;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentStateFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Turning a decision into a consent state, against the shared decision vectors
 */
class DecisionPolicyTest extends TestCase
{
    private const DEFAULT_ID = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';
    private const DEFAULT_DECIDED_AT = 1794528000;

    /**
     * @var DecisionPolicy
     */
    private DecisionPolicy $decisions;

    protected function setUp(): void
    {
        $this->decisions = new DecisionPolicy(new ConsentStateFactoryFake(), new CategoryCodeGrammar());
    }

    /**
     * @param array<mixed> $policy
     * @param array<mixed> $case
     */
    #[DataProvider('cases')]
    public function testTheVectorCase(array $policy, array $case): void
    {
        $built = Vectors::policy($policy, new PolicyFactoryFake(), new PolicyCategoryFactoryFake());
        $method = DecisionMethod::from(Vectors::string($case, 'method'));
        $id = array_key_exists('id', $case) ? Vectors::string($case, 'id') : self::DEFAULT_ID;
        $decidedAt = array_key_exists('decidedAt', $case) ? Vectors::int($case, 'decidedAt') : self::DEFAULT_DECIDED_AT;

        if (array_key_exists('error', $case)) {
            $this->assertRefused(
                InvalidDecisionReason::from(Vectors::string($case, 'error')),
                fn () => $this->decisions->decide($built, $method, Vectors::strings($case, 'chosen'), $id, $decidedAt)
            );
            return;
        }

        $state = $this->decisions->decide($built, $method, Vectors::strings($case, 'chosen'), $id, $decidedAt);

        self::assertTrue($state->isDecided());
        self::assertSame(Vectors::strings($case, 'granted'), $state->getGrantedCodes());
        self::assertSame($method, $state->getMethod(), 'The method is kept as given.');
        self::assertSame($built->getRevision(), $state->getRevision());
        self::assertSame($id, $state->getId());
        self::assertSame($decidedAt, $state->getDecidedAt());
    }

    public function testTheVectorsNameEveryMethodAndEveryReason(): void
    {
        $methods = [];
        $errors = [];
        foreach (Vectors::records(Vectors::load('decision'), 'cases') as $case) {
            $methods[] = Vectors::string($case, 'method');
            if (array_key_exists('error', $case)) {
                $errors[] = Vectors::string($case, 'error');
            }
        }

        foreach (DecisionMethod::cases() as $method) {
            self::assertContains($method->value, $methods);
        }
        foreach (['invalid_id', 'invalid_time', 'invalid_code', 'unknown_code'] as $reason) {
            self::assertContains($reason, $errors);
        }
    }

    /**
     * @return array<string, array{0: array<mixed>, 1: array<mixed>}>
     */
    public static function cases(): array
    {
        $vectors = Vectors::load('decision');
        $policies = Vectors::map($vectors['policies'] ?? null, 'policies');
        $cases = [];
        foreach (Vectors::records($vectors, 'cases') as $index => $case) {
            $name = Vectors::string($case, 'policy');
            $cases['case #' . $index] = [Vectors::map($policies[$name] ?? null, $name), $case];
        }

        return $cases;
    }

    /**
     * @param InvalidDecisionReason $reason
     * @param callable(): mixed $decide
     */
    private function assertRefused(InvalidDecisionReason $reason, callable $decide): void
    {
        try {
            $decide();
        } catch (InvalidDecisionException $exception) {
            self::assertSame($reason, $exception->getReason());
            return;
        }

        self::fail('The decision was not refused; expected ' . $reason->value . '.');
    }
}
