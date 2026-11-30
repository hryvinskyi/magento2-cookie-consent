<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\HostHoldBack;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleEntryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleSetFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision\Fake\BlockingRuleFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision\Fake\RuleStoreFake;
use PHPUnit\Framework\TestCase;

/**
 * Which stored rule already holds a host back: the one that has the host, else the active script rule the
 * storefront would apply to the host's root
 */
class HostHoldBackTest extends TestCase
{
    /**
     * @var RuleStoreFake
     */
    private RuleStoreFake $rules;

    protected function setUp(): void
    {
        $this->rules = new RuleStoreFake();
    }

    public function testARuleThatHasTheHostHoldsItBackAsTheDatabaseComparesText(): void
    {
        $this->rules->rules = [
            new BlockingRuleFake(RuleTarget::EmbedSrc, 'cdn.example.com', 'marketing', '', true, 1),
            (new BlockingRuleFake(RuleTarget::ScriptSrc, 'other.example', 'marketing', '', false, 2))
                ->withPatterns(['other.example', 'CDN.Example.com']),
        ];

        self::assertSame(2, $this->holdBack()->holderOf('cdn.example.com')?->getId());
        self::assertSame(1, $this->rules->reads, 'The rules are read once.');
    }

    public function testTheActiveScriptRuleTheStorefrontWouldApplyHoldsTheHostBack(): void
    {
        $this->rules->rules = [
            new BlockingRuleFake(RuleTarget::ScriptSrc, '*.example.com', 'statistics', '', true, 3),
            new BlockingRuleFake(RuleTarget::ScriptSrc, '*.cdn.example.com', 'marketing', '', true, 4),
        ];

        self::assertSame(4, $this->holdBack()->holderOf('static.cdn.example.com')?->getId(), 'The longer host wins.');
    }

    public function testAnInactiveRuleAPathPrefixAndAnEmbedRuleDoNotHoldTheHostBack(): void
    {
        $this->rules->rules = [
            new BlockingRuleFake(RuleTarget::ScriptSrc, '*.example.com', 'statistics', '', false, 5),
            new BlockingRuleFake(RuleTarget::ScriptSrc, 'cdn.example.com/tags/', 'statistics', '', true, 6),
            new BlockingRuleFake(RuleTarget::EmbedSrc, '*.example.com', 'statistics', '', true, 7),
        ];

        self::assertNull($this->holdBack()->holderOf('cdn.example.com'));
    }

    public function testAHostNoAddressPatternCanNameHasNoHolder(): void
    {
        self::assertNull($this->holdBack()->holderOf('not a host'));
        self::assertSame(0, $this->rules->reads);
    }

    private function holdBack(): HostHoldBack
    {
        return new HostHoldBack(
            $this->rules,
            new BlockingRuleFactoryFake(),
            new RulePatternFactoryFake(),
            new RuleEntryFactoryFake(),
            new RuleSetFactoryFake()
        );
    }
}
