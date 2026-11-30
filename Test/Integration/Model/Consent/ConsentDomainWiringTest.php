<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Consent;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\ConsentCookieCodecInterface;
use Hryvinskyi\CookieConsent\Api\ConsentFactoryInterface;
use Hryvinskyi\CookieConsent\Api\ConsentJudgeInterface;
use Hryvinskyi\CookieConsent\Api\ConsentStateFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Api\DecisionPolicyInterface;
use Hryvinskyi\CookieConsent\Api\PolicyCategoryFactoryInterface;
use Hryvinskyi\CookieConsent\Api\PolicyFactoryInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Every consent port resolves through the real container, and the values its factories create work together
 */
class ConsentDomainWiringTest extends TestCase
{
    private const ID = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';
    private const DECIDED_AT = 1794528000;

    public function testADecisionRoundTripsThroughTheCookieAndIsJudgedDecided(): void
    {
        $policy = $this->policy();

        $state = $this->get(DecisionPolicyInterface::class)->decide(
            $policy,
            DecisionMethod::Custom,
            ['marketing'],
            self::ID,
            self::DECIDED_AT
        );
        $codec = $this->get(ConsentCookieCodecInterface::class);
        $value = $codec->encode($state);
        $decoded = $codec->decode($value);
        $consent = $this->get(ConsentJudgeInterface::class)->judge($policy, $decoded, self::DECIDED_AT + 60, false);

        self::assertSame('1.' . self::ID . '.7.' . self::DECIDED_AT . '.custom.necessary-marketing', $value);
        self::assertSame(DecisionMethod::Custom, $decoded->getMethod());
        self::assertSame(['necessary', 'marketing'], $decoded->getGrantedCodes());
        self::assertTrue($consent->isDecided());
        self::assertSame(['necessary', 'marketing'], $consent->getAllowedCodes());
        self::assertSame(self::ID, $consent->getId());
        self::assertSame(DecisionMethod::Custom, $consent->getMethod());
        self::assertSame(self::DECIDED_AT, $consent->getDecidedAt());
    }

    public function testTheUndecidedValuesAreCreatedWithoutAMethod(): void
    {
        $state = $this->get(ConsentStateFactoryInterface::class)->undecided();
        $consent = $this->get(ConsentFactoryInterface::class)->undecided(['necessary']);
        $judged = $this->get(ConsentJudgeInterface::class)->judge($this->policy(), $state, self::DECIDED_AT, false);

        self::assertFalse($state->isDecided());
        self::assertNull($state->getMethod());
        self::assertSame('', $this->get(ConsentCookieCodecInterface::class)->encode($state));
        self::assertFalse($consent->isDecided());
        self::assertNull($consent->getMethod());
        self::assertFalse($judged->isDecided());
        self::assertSame(
            ['necessary', 'statistics', 'marketing'],
            $judged->getAllowedCodes(),
            'The policy is opt-out.'
        );
        self::assertNull($judged->getId());
    }

    public function testAnUnreadableCookieIsUndecided(): void
    {
        self::assertFalse($this->get(ConsentCookieCodecInterface::class)->decode('1.not-a-cookie')->isDecided());
    }

    public function testTheGrammarResolves(): void
    {
        self::assertTrue($this->get(CategoryCodeGrammarInterface::class)->isValid('necessary'));
    }

    public function testThePolicyFactoryKeepsItsArguments(): void
    {
        $policy = $this->policy('a1b2');

        self::assertSame(ConsentModel::OptOut, $policy->getModel());
        self::assertSame(7, $policy->getRevision());
        self::assertSame(86400, $policy->getLifetime());
        self::assertSame(['necessary', 'statistics', 'marketing'], $policy->getCodes());
        self::assertSame('necessary', $policy->getEssentialCode());
        self::assertSame('Statistics', $policy->getCategories()[1]->getName());
        self::assertSame('a1b2', $policy->getHash());
    }

    /**
     * @param string $hash
     * @return PolicyInterface
     */
    private function policy(string $hash = ''): PolicyInterface
    {
        $categories = $this->get(PolicyCategoryFactoryInterface::class);

        return $this->get(PolicyFactoryInterface::class)->create(
            ConsentModel::OptOut,
            7,
            86400,
            [
                $categories->create('necessary', true, 'Necessary', 'Always on.'),
                $categories->create('statistics', false, 'Statistics', 'Counting visits.'),
                $categories->create('marketing', false, 'Marketing', 'Advertising.'),
            ],
            $hash
        );
    }

    /**
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function get(string $type): object
    {
        $service = Bootstrap::getObjectManager()->get($type);
        if (!$service instanceof $type) {
            self::fail('The container does not resolve ' . $type . '.');
        }

        return $service;
    }
}
