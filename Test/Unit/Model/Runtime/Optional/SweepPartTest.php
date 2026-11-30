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
use Hryvinskyi\CookieConsent\Model\Runtime\SweepPart;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Optional\Fake\DeclaredListFake;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The sweep is on the page exactly when the declared list holds a tracker of one of the store's categories other
 * than the essential one, and has no slice of its own
 */
class SweepPartTest extends TestCase
{
    public function testItIsTheSweepFileOfThisModuleWithNoSlice(): void
    {
        $part = new SweepPart(new DeclaredListFake(), new StorefrontPolicyFake($this->policy()));

        self::assertSame('sweep', $part->getCode());
        self::assertSame('Hryvinskyi_CookieConsent::js/runtime/sweep.js', $part->getFileId());
        self::assertSame([], $part->config(1));
    }

    /**
     * @param list<array{string, string, string}> $entries
     * @param bool $active
     */
    #[DataProvider('lists')]
    public function testItIsActiveOnlyWithSomethingToSweep(array $entries, bool $active): void
    {
        $declared = new DeclaredListFake($entries);
        $part = new SweepPart($declared, new StorefrontPolicyFake($this->policy()));

        self::assertSame($active, $part->isActive(4));
        self::assertSame([4], $declared->asked);
    }

    /**
     * @return array<string, array{list<array{string, string, string}>, bool}>
     */
    public static function lists(): array
    {
        return [
            'no tracker' => [[], false],
            'only essential trackers' => [
                [['form_key', 'cookie', 'necessary'], ['cache_*', 'local_storage', 'necessary']],
                false,
            ],
            'a tracker of a category the policy does not hold' => [
                [['form_key', 'cookie', 'necessary'], ['legacy_*', 'cookie', 'retired']],
                false,
            ],
            'a statistics cookie' => [
                [['form_key', 'cookie', 'necessary'], ['stats_*', 'cookie', 'statistics']],
                true,
            ],
            'a preferences storage key' => [
                [['recently_viewed', 'local_storage', 'preferences']],
                true,
            ],
            'a marketing session key after an unknown category' => [
                [['legacy_*', 'cookie', 'retired'], ['ab_test', 'session_storage', 'marketing']],
                true,
            ],
        ];
    }

    public function testTheSharedFixturesListGivesTheSweepSomethingToDo(): void
    {
        $pattern = Vectors::map(Vectors::load('slices')['pattern'] ?? null, 'pattern');
        $entries = [];
        foreach (Vectors::map($pattern['slice'] ?? null, 'pattern.slice') as $index => $entry) {
            $entry = Vectors::map($entry, 'pattern.slice[' . $index . ']');
            $entries[] = [Vectors::string($entry, '0'), Vectors::string($entry, '1'), Vectors::string($entry, '2')];
        }

        $part = new SweepPart(new DeclaredListFake($entries), new StorefrontPolicyFake($this->policy()));

        self::assertTrue($part->isActive(1));
    }

    public function testAListThatCannotBeReadIsThrownSoThePartIsLeftOut(): void
    {
        $part = new SweepPart(
            new DeclaredListFake([], new \RuntimeException('The tracker table cannot be read.')),
            new StorefrontPolicyFake($this->policy())
        );

        $this->expectException(\RuntimeException::class);

        $part->isActive(1);
    }

    public function testAnUnavailablePolicyIsThrownSoThePartIsLeftOut(): void
    {
        $policies = new class implements StorefrontPolicyInterface {
            public function forStore(int $storeId): PolicyInterface
            {
                throw new PolicyUnavailableException(PolicyUnavailableReason::InvalidPolicy, $storeId);
            }
        };
        $part = new SweepPart(new DeclaredListFake([['stats_*', 'cookie', 'statistics']]), $policies);

        $this->expectException(PolicyUnavailableException::class);

        $part->isActive(1);
    }

    /**
     * The four seeded categories, `necessary` the essential one
     *
     * @return PolicyInterface
     */
    private function policy(): PolicyInterface
    {
        $gates = Vectors::map(Vectors::load('slices')['gates'] ?? null, 'gates');

        return Vectors::policy(
            Vectors::map($gates['policy'] ?? null, 'gates.policy'),
            new PolicyFactoryFake(),
            new PolicyCategoryFactoryFake()
        );
    }
}
