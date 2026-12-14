<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Consent;

use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\PolicyCategoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPolicyReason;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Consent\Policy;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ConsentStateFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\UncheckedPolicyCategory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A policy cannot be built broken, and says whether a consent state still applies
 */
class PolicyTest extends TestCase
{
    private const ID = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';
    private const DECIDED_AT = 1794528000;
    private const LIFETIME = 86400;

    public function testItKeepsItsCategoriesInDisplayOrder(): void
    {
        $policy = $this->policy([['statistics', false], ['necessary', true], ['marketing', false]], 'abc');

        self::assertSame(ConsentModel::OptIn, $policy->getModel());
        self::assertSame(7, $policy->getRevision());
        self::assertSame(self::LIFETIME, $policy->getLifetime());
        self::assertSame(['statistics', 'necessary', 'marketing'], $policy->getCodes());
        self::assertSame(
            ['statistics', 'necessary', 'marketing'],
            array_map(static fn (PolicyCategoryInterface $c): string => $c->getCode(), $policy->getCategories())
        );
        self::assertSame('necessary', $policy->getEssentialCode());
        self::assertSame('abc', $policy->getHash());
        self::assertTrue($policy->hasCode('marketing'));
        self::assertFalse($policy->hasCode('advertising'));
    }

    public function testItGrantsBeforeADecisionOnlyItsOwnOptionalCategoriesInDisplayOrder(): void
    {
        $policy = new Policy(
            new CategoryCodeGrammar(),
            ConsentModel::OptIn,
            7,
            self::LIFETIME,
            $this->categories([['necessary', true], ['statistics', false], ['marketing', false]]),
            '',
            ['marketing', 'necessary', 'advertising', 'statistics']
        );

        self::assertSame(['statistics', 'marketing'], $policy->getGrantedBeforeDecision());
    }

    public function testItsHashIsEmptyUntilGiven(): void
    {
        self::assertSame('', $this->policy([['necessary', true]])->getHash());
    }

    public function testTheBoundsThemselvesAreAccepted(): void
    {
        $categories = [['necessary', true]];
        for ($i = 1; $i < 32; $i++) {
            $categories[] = [sprintf('category_%02d', $i), false];
        }

        $policy = new Policy(
            new CategoryCodeGrammar(),
            ConsentModel::OptIn,
            999999999,
            1,
            $this->categories($categories)
        );

        self::assertCount(32, $policy->getCodes());
    }

    /**
     * @param int $revision
     * @param int $lifetime
     * @param list<array{0: string, 1: bool}> $categories
     * @param InvalidPolicyReason $reason
     */
    #[DataProvider('refusals')]
    public function testABrokenPolicyIsRefused(
        int $revision,
        int $lifetime,
        array $categories,
        InvalidPolicyReason $reason
    ): void {
        try {
            new Policy(
                new CategoryCodeGrammar(),
                ConsentModel::OptIn,
                $revision,
                $lifetime,
                $this->unvalidatedCategories($categories)
            );
        } catch (InvalidPolicyException $exception) {
            self::assertSame($reason, $exception->getReason());
            return;
        }

        self::fail('The policy was not refused; expected ' . $reason->value . '.');
    }

    /**
     * @return array<string, array{0: int, 1: int, 2: list<array{0: string, 1: bool}>, 3: InvalidPolicyReason}>
     */
    public static function refusals(): array
    {
        $valid = [['necessary', true], ['marketing', false]];
        $tooMany = [['necessary', true]];
        for ($i = 1; $i <= 32; $i++) {
            $tooMany[] = [sprintf('category_%02d', $i), false];
        }

        return [
            'revision zero' => [0, 1, $valid, InvalidPolicyReason::InvalidRevision],
            'a ten-digit revision' => [1000000000, 1, $valid, InvalidPolicyReason::InvalidRevision],
            'lifetime zero' => [7, 0, $valid, InvalidPolicyReason::InvalidLifetime],
            'a negative lifetime' => [7, -1, $valid, InvalidPolicyReason::InvalidLifetime],
            '33 categories' => [7, 1, $tooMany, InvalidPolicyReason::TooManyCategories],
            'a code outside the grammar' => [
                7, 1, [['necessary', true], ['Marketing', false]], InvalidPolicyReason::InvalidCode,
            ],
            'a repeated code' => [
                7, 1, [['necessary', true], ['necessary', false]], InvalidPolicyReason::DuplicateCode,
            ],
            'no category' => [7, 1, [], InvalidPolicyReason::MissingEssential],
            'no essential category' => [
                7, 1, [['necessary', false], ['marketing', false]], InvalidPolicyReason::MissingEssential,
            ],
            'two essential categories' => [
                7, 1, [['necessary', true], ['marketing', true]], InvalidPolicyReason::SeveralEssential,
            ],
            'the revision first' => [0, 0, [], InvalidPolicyReason::InvalidRevision],
        ];
    }

    public function testAnUndecidedStateIsNeverValid(): void
    {
        $states = new ConsentStateFactoryFake();

        self::assertFalse($this->policy([['necessary', true]])->validates($states->undecided(), self::DECIDED_AT));
    }

    #[DataProvider('validity')]
    public function testItValidatesAStateByRevisionAndAge(int $revision, int $now, bool $valid): void
    {
        $state = (new ConsentStateFactoryFake())->decided(
            self::ID,
            $revision,
            self::DECIDED_AT,
            DecisionMethod::AcceptAll,
            ['necessary']
        );

        self::assertSame($valid, $this->policy([['necessary', true]])->validates($state, $now));
    }

    /**
     * @return array<string, array{0: int, 1: int, 2: bool}>
     */
    public static function validity(): array
    {
        return [
            'the moment of the decision' => [7, self::DECIDED_AT, true],
            'the last second of the lifetime' => [7, self::DECIDED_AT + self::LIFETIME - 1, true],
            'the first second after it' => [7, self::DECIDED_AT + self::LIFETIME, false],
            'decided 300 seconds ahead' => [7, self::DECIDED_AT - 300, true],
            'decided 301 seconds ahead' => [7, self::DECIDED_AT - 301, false],
            'an older revision' => [6, self::DECIDED_AT, false],
            'a newer revision' => [8, self::DECIDED_AT, false],
        ];
    }

    /**
     * @param list<array{0: string, 1: bool}> $categories
     * @param string $hash
     * @return Policy
     */
    private function policy(array $categories, string $hash = ''): Policy
    {
        return new Policy(
            new CategoryCodeGrammar(),
            ConsentModel::OptIn,
            7,
            self::LIFETIME,
            $this->categories($categories),
            $hash
        );
    }

    /**
     * @param list<array{0: string, 1: bool}> $categories
     * @return list<PolicyCategoryInterface>
     */
    private function categories(array $categories): array
    {
        $factory = new PolicyCategoryFactoryFake();

        return array_map(
            static fn (array $c): PolicyCategoryInterface => $factory->create($c[0], $c[1], $c[0], ''),
            $categories
        );
    }

    /**
     * Categories that skip their own code check, so the policy's check is the one that runs
     *
     * @param list<array{0: string, 1: bool}> $categories
     * @return list<PolicyCategoryInterface>
     */
    private function unvalidatedCategories(array $categories): array
    {
        return array_map(
            static fn (array $c): PolicyCategoryInterface => new UncheckedPolicyCategory($c[0], $c[1]),
            $categories
        );
    }
}
