<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\BlockingItem;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\ConsentWizardScenario;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\TrackersBlockingScenario;
use PHPUnit\Framework\TestCase;

/**
 * The blocking item gives the fixture's slice — the stored rules and a suggestion for an uncovered provider — and its
 * save changes stored rules by id and creates new ones by key with origin `setup`, one outcome per rule; a new rule
 * sent again, or twice in one body, is created once
 */
class BlockingItemTest extends TestCase
{
    use ConsentWizardScenario;
    use TrackersBlockingScenario;

    public function testTheItemGivesTheContractSlice(): void
    {
        $item = new BlockingItem($this->blockingSlice());

        self::assertSame('blocking', $item->getId());
        self::assertSame('Hryvinskyi_CookieConsent::setup', $item->getAclResource());
        $this->assertContract($item->getEndpoints(), 'items', 'blocking', 'endpoints');
        $this->assertContract($item->state(), 'items', 'blocking', 'state');
    }

    public function testTheSaveAnswersOneOutcomePerRuleAndTheNewSlice(): void
    {
        $body = $this->contractBody('items', 'blocking', 'save', 'body');

        $this->assertContract($this->blockingSave()->save($body), 'items', 'blocking', 'save', 'answer');

        $created = $this->ruleStore()->getById(5);
        self::assertSame(
            [RuleTarget::ScriptSrc, RuleOrigin::Setup, 'Sample Analytics'],
            [$created->getTarget(), $created->getOrigin(), $created->getProvider()]
        );
        self::assertFalse($this->ruleStore()->getById(3)->isActive(), 'switching a stored rule off is stored');
    }

    public function testTheSameBodyAgainCreatesNothingTwice(): void
    {
        $body = $this->contractBody('items', 'blocking', 'save', 'body');
        $this->blockingSave()->save($body);
        $saves = $this->ruleStore()->saves;

        $this->assertContract($this->blockingSave()->save($body), 'items', 'blocking', 'repeat', 'answer');

        self::assertSame($saves, $this->ruleStore()->saves);
        self::assertCount(3, $this->ruleStore()->getList());
    }

    public function testANewRuleIsRecognisedByItsKindAndFirstAddressWhateverItsLetterCase(): void
    {
        $rule = static fn (string $key, string $address): array => [
            'key' => $key,
            'title' => 'Sample Ads',
            'kind' => 'script',
            'addresses' => [$address],
            'category' => 'marketing',
            'active' => true,
            'placeholder' => false,
        ];

        $answer = $this->blockingSave()->save(['rules' => [
            $rule('script:tags.example.com/ads.js', 'tags.example.com/ads.js'),
            $rule('script:tags.example.com/ads.js', ' Tags.Example.com/ads.js '),
            $rule('script:widget.example.net/loader.js', 'WIDGET.example.net/loader.js'),
        ]]);

        self::assertSame(
            [
                ['id' => 5, 'key' => 'script:tags.example.com/ads.js', 'outcome' => 'saved', 'reason' => null],
                ['id' => 5, 'key' => 'script:tags.example.com/ads.js', 'outcome' => 'already', 'reason' => null],
                ['id' => 4, 'key' => 'script:widget.example.net/loader.js', 'outcome' => 'already', 'reason' => null],
            ],
            $answer['outcomes']['rules']
        );
        self::assertCount(3, $this->ruleStore()->getList());
    }

    public function testAnEmbedWithTheAddressOfAScriptRuleIsANewRule(): void
    {
        $answer = $this->blockingSave()->save(['rules' => [[
            'key' => 'embed:widget.example.net/loader.js',
            'title' => 'Chat frame',
            'kind' => 'embed',
            'addresses' => ['widget.example.net/loader.js'],
            'category' => 'preferences',
            'active' => true,
            'placeholder' => true,
        ]]]);

        self::assertSame('saved', $answer['outcomes']['rules'][0]['outcome'] ?? null);
    }

    public function testAStoredRuleThatNoLongerExistsOrBreaksARuleIsRefusedAlone(): void
    {
        $stored = static fn (int $id, string $category): array => [
            'id' => $id,
            'title' => 'Chat widget',
            'kind' => 'script',
            'addresses' => ['widget.example.net/loader.js'],
            'category' => $category,
            'active' => true,
            'placeholder' => true,
        ];

        $answer = $this->blockingSave()->save(['rules' => [
            $stored(404, 'preferences'),
            $stored(4, 'support'),
            $stored(4, 'preferences'),
        ]]);

        self::assertSame(
            [
                ['id' => 404, 'key' => null, 'outcome' => 'refused', 'reason' => 'unknown_rule'],
                ['id' => 4, 'key' => null, 'outcome' => 'refused', 'reason' => 'category_unknown'],
                ['id' => 4, 'key' => null, 'outcome' => 'saved', 'reason' => null],
            ],
            $answer['outcomes']['rules']
        );
        self::assertTrue($this->ruleStore()->getById(4)->isActive());
    }

    public function testABodyOfAnotherShapeIsRefused(): void
    {
        try {
            $this->blockingSave()->save($this->contractBody('items', 'blocking', 'invalid', 'body'));
            self::fail('The body was taken.');
        } catch (InvalidWizardRequestException $refusal) {
            $this->assertContract(['error' => $refusal->getReason()], 'items', 'blocking', 'invalid', 'answer');
        }
        self::assertSame(0, $this->ruleStore()->saves);
    }
}
