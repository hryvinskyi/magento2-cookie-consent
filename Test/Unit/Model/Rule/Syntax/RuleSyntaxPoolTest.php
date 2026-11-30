<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule\Syntax;

use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Model\Rule\Syntax\AddressRuleSyntax;
use Hryvinskyi\CookieConsent\Model\Rule\Syntax\InlineRuleSyntax;
use Hryvinskyi\CookieConsent\Model\Rule\Syntax\RuleSyntaxPool;
use PHPUnit\Framework\TestCase;

/**
 * The pool holds one syntax for every rule target and nothing else, or refuses to be built
 */
class RuleSyntaxPoolTest extends TestCase
{
    public function testEachTargetGetsTheSyntaxMappedToIt(): void
    {
        $address = new AddressRuleSyntax();
        $inline = new InlineRuleSyntax();
        $pool = new RuleSyntaxPool(['script_src' => $address, 'embed_src' => $address, 'script_inline' => $inline]);

        self::assertSame($address, $pool->get(RuleTarget::ScriptSrc));
        self::assertSame($address, $pool->get(RuleTarget::EmbedSrc));
        self::assertSame($inline, $pool->get(RuleTarget::ScriptInline));
    }

    public function testAMissingTargetIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('embed_src');

        new RuleSyntaxPool(['script_src' => new AddressRuleSyntax(), 'script_inline' => new InlineRuleSyntax()]);
    }

    public function testATargetThatDoesNotExistIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $address = new AddressRuleSyntax();
        new RuleSyntaxPool([
            'script_src' => $address,
            'embed_src' => $address,
            'script_inline' => new InlineRuleSyntax(),
            'style_src' => $address,
        ]);
    }
}
