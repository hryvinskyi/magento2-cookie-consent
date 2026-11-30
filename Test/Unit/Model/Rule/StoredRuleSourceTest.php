<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Model\Rule\StoredRuleSource;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleEntryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * The merchant's stored rules as a source: the active ones, in the repository's order, the same for every store, one
 * entry per pattern carrying the rule's own fields; a rule that no longer makes entries is left out as a whole
 */
class StoredRuleSourceTest extends TestCase
{
    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->logger = new LoggerFake();
    }

    public function testItsCodeIsInTheCategoryCodeGrammar(): void
    {
        self::assertSame('stored', $this->source(new BlockingRuleRepositoryFake())->getCode());
    }

    public function testTheActiveRulesAreReturnedInTheRepositorysOrder(): void
    {
        $source = $this->source(new BlockingRuleRepositoryFake([
            new BlockingRuleFake(RuleTarget::ScriptSrc, 'b.example.com', 'marketing', 'B', true, 2),
            new BlockingRuleFake(RuleTarget::ScriptInline, 'measure(', 'statistics', '', false, 3),
            new BlockingRuleFake(RuleTarget::EmbedSrc, 'a.example.com/embed/', 'preferences', 'Map', true, 5),
        ]));

        self::assertSame(
            [
                ['script_src', 'b.example.com', 'marketing', 'B'],
                ['embed_src', 'a.example.com/embed/', 'preferences', 'Map'],
            ],
            $this->summary($source->rules(1))
        );
        self::assertSame($this->summary($source->rules(1)), $this->summary($source->rules(2)));
        self::assertSame([], $this->logger->records);
    }

    public function testARowThatNoLongerMakesARuleIsLeftOutAloneAndLogged(): void
    {
        $source = $this->source(new BlockingRuleRepositoryFake([
            new BlockingRuleFake(RuleTarget::ScriptSrc, 'Not A Host', 'marketing', '', true, 7),
            new BlockingRuleFake(RuleTarget::ScriptSrc, 'example.com', 'Not A Code', '', true, 8),
            new BlockingRuleFake(RuleTarget::ScriptSrc, 'example.org', 'marketing', '', true, 9),
        ]));

        self::assertSame([['script_src', 'example.org', 'marketing', '']], $this->summary($source->rules(1)));
        self::assertCount(2, $this->logger->records);
        self::assertSame(LogLevel::CRITICAL, $this->logger->records[0]['level']);
        self::assertSame(7, $this->logger->records[0]['context']['rule_id']);
        self::assertSame(8, $this->logger->records[1]['context']['rule_id']);
    }

    public function testARuleWithSeveralPatternsIsOneEntryPerPatternCarryingTheRule(): void
    {
        $videos = (new BlockingRuleFake(RuleTarget::EmbedSrc, '', 'marketing', 'Example videos', true, 4))
            ->withPatterns(['video.example.com/embed', 'video-nocookie.example.com/embed']);
        $videos->setPlaceholderTitle('Example video')->setProvider('Example Video');
        $maps = new BlockingRuleFake(RuleTarget::EmbedSrc, 'maps.example.com/embed', 'marketing', 'Maps', true, 6);
        $maps->setPlaceholder(false);

        self::assertSame(
            [
                ['video.example.com/embed', 4, 'Example videos', true, 'Example video', 'Example Video'],
                ['video-nocookie.example.com/embed', 4, 'Example videos', true, 'Example video', 'Example Video'],
                ['maps.example.com/embed', 6, 'Maps', false, '', ''],
            ],
            array_map(
                static fn (BlockingRuleDataInterface $rule): array => [
                    $rule->getPattern()->getValue(),
                    $rule->getRuleId(),
                    $rule->getLabel(),
                    $rule->hasPlaceholder(),
                    $rule->getPlaceholderTitle(),
                    $rule->getProvider(),
                ],
                $this->source(new BlockingRuleRepositoryFake([$videos, $maps]))->rules(1)
            )
        );
    }

    public function testARuleWithOneBadPatternOrNoneIsLeftOutAsAWhole(): void
    {
        $source = $this->source(new BlockingRuleRepositoryFake([
            (new BlockingRuleFake(RuleTarget::ScriptSrc, '', 'marketing', '', true, 3))
                ->withPatterns(['good.example.com', 'Not A Host']),
            (new BlockingRuleFake(RuleTarget::ScriptSrc, '', 'marketing', '', true, 4))->withPatterns([]),
            new BlockingRuleFake(RuleTarget::ScriptSrc, 'example.org', 'marketing', '', true, 9),
        ]));

        self::assertSame([['script_src', 'example.org', 'marketing', '']], $this->summary($source->rules(1)));
        self::assertSame(3, $this->logger->records[0]['context']['rule_id']);
        self::assertSame(4, $this->logger->records[1]['context']['rule_id']);
    }

    private function source(BlockingRuleRepositoryFake $repository): StoredRuleSource
    {
        return new StoredRuleSource(
            $repository,
            new RulePatternFactoryFake(),
            new RuleEntryFactoryFake(),
            $this->logger
        );
    }

    /**
     * @param list<BlockingRuleDataInterface> $rules
     * @return list<array{string, string, string, string}>
     */
    private function summary(array $rules): array
    {
        return array_map(
            static fn (BlockingRuleDataInterface $rule): array => [
                $rule->getPattern()->getTarget()->value,
                $rule->getPattern()->getValue(),
                $rule->getCategoryCode(),
                $rule->getLabel(),
            ],
            $rules
        );
    }
}
