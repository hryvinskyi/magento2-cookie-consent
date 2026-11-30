<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional;

use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException;
use Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableReason;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\GatesPart;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\TestCase;

/**
 * The gates are on every page, with the codes of the store's categories in the policy's order as their slice
 */
class GatesPartTest extends TestCase
{
    public function testItIsTheGatesFileOfThisModule(): void
    {
        $part = new GatesPart(new StorefrontPolicyFake($this->fixturePolicy()));

        self::assertSame('gates', $part->getCode());
        self::assertSame('Hryvinskyi_CookieConsent::js/runtime/gates.js', $part->getFileId());
    }

    public function testItIsActiveForEveryStoreWithoutReadingThePolicy(): void
    {
        $policies = new StorefrontPolicyFake($this->fixturePolicy());
        $part = new GatesPart($policies);

        self::assertTrue($part->isActive(1));
        self::assertTrue($part->isActive(7));
        self::assertSame([], $policies->asked);
    }

    public function testTheSliceBuiltFromTheFixturesPolicyIsTheFixturesSlice(): void
    {
        $gates = Vectors::map(Vectors::load('slices')['gates'] ?? null, 'gates');
        $policies = new StorefrontPolicyFake($this->fixturePolicy());

        self::assertSame(Vectors::strings($gates, 'slice'), (new GatesPart($policies))->config(3));
        self::assertSame([3], $policies->asked);
    }

    public function testTheSliceFollowsThePolicysOrder(): void
    {
        $policy = Vectors::policy(
            [
                'model' => 'opt_out',
                'revision' => 2,
                'lifetime' => 3600,
                'categories' => [
                    ['code' => 'marketing', 'essential' => false],
                    ['code' => 'necessary', 'essential' => true],
                    ['code' => 'own_code', 'essential' => false],
                ],
            ],
            new PolicyFactoryFake(),
            new PolicyCategoryFactoryFake()
        );

        self::assertSame(
            ['marketing', 'necessary', 'own_code'],
            (new GatesPart(new StorefrontPolicyFake($policy)))->config(1)
        );
    }

    public function testAnUnavailablePolicyIsThrownSoThePartIsLeftOut(): void
    {
        $policies = new class implements StorefrontPolicyInterface {
            public function forStore(int $storeId): PolicyInterface
            {
                throw new PolicyUnavailableException(PolicyUnavailableReason::InvalidPolicy, $storeId);
            }
        };

        $this->expectException(PolicyUnavailableException::class);

        (new GatesPart($policies))->config(5);
    }

    /**
     * The policy of the shared slice fixture's gates entry
     *
     * @return PolicyInterface
     */
    private function fixturePolicy(): PolicyInterface
    {
        $gates = Vectors::map(Vectors::load('slices')['gates'] ?? null, 'gates');

        return Vectors::policy(
            Vectors::map($gates['policy'] ?? null, 'gates.policy'),
            new PolicyFactoryFake(),
            new PolicyCategoryFactoryFake()
        );
    }
}
