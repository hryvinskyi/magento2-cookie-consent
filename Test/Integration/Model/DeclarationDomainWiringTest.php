<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model;

use Hryvinskyi\CookieConsent\Api\BlockingRuleDataFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\DeclaredTrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Api\RuleMatchFactoryInterface;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;
use Hryvinskyi\CookieConsent\Api\RuleSetFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerMatcherFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Every declaration port resolves through the real container, and the matcher and the rule set its factories build
 * answer through the values the container creates
 */
class DeclarationDomainWiringTest extends TestCase
{
    public function testAMatcherBuiltByTheResolvedFactoriesFindsTheTrackerOfAName(): void
    {
        $patterns = $this->get(TrackerPatternFactoryInterface::class);
        $trackers = $this->get(DeclaredTrackerFactoryInterface::class);

        $matcher = $this->get(TrackerMatcherFactoryInterface::class)->create([
            $trackers->create($patterns->create('_ga*'), StorageKind::Cookie, 'statistics'),
            $trackers->create($patterns->create('_ga_*'), StorageKind::Cookie, 'marketing'),
            $trackers->create($patterns->create('form_key'), StorageKind::Cookie, 'necessary', true),
        ]);

        $wildcard = $matcher->match('_ga_ABC123', StorageKind::Cookie);
        $exact = $matcher->match('form_key', StorageKind::Cookie);

        self::assertNotNull($wildcard);
        self::assertNotNull($exact);
        self::assertSame('_ga_*', $wildcard->getPattern()->getValue());
        self::assertSame('marketing', $wildcard->getCategoryCode());
        self::assertFalse($wildcard->isRequired());
        self::assertSame('necessary', $exact->getCategoryCode());
        self::assertTrue($exact->isRequired());
        self::assertNull($matcher->match('_ga_ABC123', StorageKind::LocalStorage));
    }

    public function testARuleSetBuiltByTheResolvedFactoriesFindsTheCategoryOfEachTarget(): void
    {
        $patterns = $this->get(RulePatternFactoryInterface::class);
        $rules = $this->get(BlockingRuleDataFactoryInterface::class);

        $ruleSet = $this->get(RuleSetFactoryInterface::class)->create([
            $rules->create($patterns->create(RuleTarget::ScriptSrc, '*.Tracker.Example'), 'statistics', 'Counter'),
            $rules->create($patterns->create(RuleTarget::ScriptSrc, 'cdn.tracker.example'), 'marketing', 'Ads'),
            $rules->create($patterns->create(RuleTarget::ScriptInline, "tagq('config'"), 'statistics'),
            $rules->create($patterns->create(RuleTarget::EmbedSrc, 'www.video.example/embed/'), 'marketing', 'Video'),
        ]);

        $script = $ruleSet->forScript('HTTPS://CDN.Tracker.Example.:443/x.js');
        $inline = $ruleSet->forInlineScript("tagq('config', 'T-1');");
        $embed = $ruleSet->forEmbed('//www.video.example/embed/abc');

        self::assertNotNull($script);
        self::assertNotNull($inline);
        self::assertNotNull($embed);
        self::assertSame('marketing', $script->getCategoryCode());
        self::assertSame('Ads', $script->getLabel());
        self::assertSame('statistics', $inline->getCategoryCode());
        self::assertSame('', $inline->getLabel());
        self::assertSame('Video', $embed->getLabel());
        self::assertNull($ruleSet->forScript('/x.js'));
    }

    public function testTheResolvedRulePatternFactoryLowerCasesTheHostAndRefusesABadOne(): void
    {
        $patterns = $this->get(RulePatternFactoryInterface::class);

        $pattern = $patterns->create(RuleTarget::EmbedSrc, 'Tracker.Example/Pixel/');

        self::assertSame('tracker.example/Pixel/', $pattern->getValue());

        try {
            $patterns->create(RuleTarget::ScriptSrc, 'tracker.example:8080');
        } catch (InvalidPatternException $exception) {
            self::assertSame(InvalidPatternReason::Host, $exception->getReason());
            return;
        }

        self::fail('The pattern was not refused.');
    }

    public function testTheResolvedRuleMatchFactoryKeepsItsArguments(): void
    {
        $match = $this->get(RuleMatchFactoryInterface::class)->create('preferences', 'Map');

        self::assertSame('preferences', $match->getCategoryCode());
        self::assertSame('Map', $match->getLabel());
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
