<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\BlockingEdits;
use Hryvinskyi\CookieConsent\Model\Wizard\Item\RuleKinds;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The blocking item's body becomes stored rules by id and new rules by key, each with its target, addresses and
 * switches; a new rule's key is its kind and first address, trimmed and lower-cased, derived the same way every time;
 * anything of another shape refuses the whole body
 */
class BlockingEditsTest extends TestCase
{
    public function testStoredAndNewRulesAreTold(): void
    {
        $rules = $this->edits()->rules(['rules' => [
            [
                'id' => 3,
                'title' => 'Sample videos',
                'kind' => 'embed',
                'addresses' => ['video.example.net/embed', 'video-nocookie.example.net/embed'],
                'category' => 'marketing',
                'active' => false,
                'placeholder' => true,
            ],
            [
                'key' => 'script:tags.example.com/analytics.js',
                'title' => 'Sample Analytics',
                'kind' => 'script',
                'addresses' => ['tags.example.com/analytics.js'],
                'category' => 'statistics',
                'active' => true,
                'placeholder' => false,
                'provider' => 'Sample Analytics',
            ],
        ]]);

        self::assertSame(
            [
                [
                    'id' => 3,
                    'key' => null,
                    'title' => 'Sample videos',
                    'target' => RuleTarget::EmbedSrc,
                    'addresses' => ['video.example.net/embed', 'video-nocookie.example.net/embed'],
                    'category' => 'marketing',
                    'active' => false,
                    'placeholder' => true,
                    'provider' => null,
                ],
                [
                    'id' => null,
                    'key' => 'script:tags.example.com/analytics.js',
                    'title' => 'Sample Analytics',
                    'target' => RuleTarget::ScriptSrc,
                    'addresses' => ['tags.example.com/analytics.js'],
                    'category' => 'statistics',
                    'active' => true,
                    'placeholder' => false,
                    'provider' => 'Sample Analytics',
                ],
            ],
            $rules
        );
    }

    public function testANewRulesKeyIsDerivedTheSameWayTwice(): void
    {
        $edits = $this->edits();

        $first = $edits->keyFor(RuleTarget::ScriptSrc, ['tags.example.com/analytics.js', 'tags.example.com/b.js']);
        $second = $edits->keyFor(RuleTarget::ScriptSrc, [' Tags.EXAMPLE.com/analytics.js ']);

        self::assertSame('script:tags.example.com/analytics.js', $first);
        self::assertSame($first, $second);
        self::assertSame('embed:tags.example.com/analytics.js', $edits->keyFor(RuleTarget::EmbedSrc, [
            'tags.example.com/analytics.js',
        ]));
        self::assertSame('inline:', $edits->keyFor(RuleTarget::ScriptInline, []));
    }

    public function testEachKindMapsToItsTargetAndBack(): void
    {
        $kinds = new RuleKinds();

        foreach (RuleTarget::cases() as $target) {
            self::assertSame($target, $kinds->targetOf($kinds->kindOf($target)));
        }
        self::assertNull($kinds->targetOf('script_src'));
    }

    /**
     * @param array<mixed> $rule
     */
    #[DataProvider('rulesOfAnotherShape')]
    public function testARuleOfAnotherShapeRefusesTheBody(array $rule): void
    {
        try {
            $this->edits()->rules(['rules' => [$rule]]);
            self::fail('The body was taken.');
        } catch (InvalidWizardRequestException $refusal) {
            self::assertSame(InvalidWizardRequestException::REASON_BODY, $refusal->getReason());
        }
    }

    /**
     * @return array<string, array{0: array<mixed>}>
     */
    public static function rulesOfAnotherShape(): array
    {
        $rule = [
            'title' => 'Sample Ads',
            'kind' => 'script',
            'addresses' => ['tags.example.com/ads.js'],
            'category' => 'marketing',
            'active' => true,
            'placeholder' => false,
        ];

        return [
            'neither id nor key' => [$rule],
            'both id and key' => [['id' => 3, 'key' => 'script:tags.example.com/ads.js'] + $rule],
            'an empty key' => [['key' => ''] + $rule],
            'an unknown kind' => [['key' => 'k', 'kind' => 'pixel'] + $rule],
            'addresses that are no list' => [['key' => 'k', 'addresses' => 'tags.example.com/ads.js'] + $rule],
            'an address that is no text' => [['key' => 'k', 'addresses' => [5]] + $rule],
            'a switch that is no flag' => [['key' => 'k', 'active' => 1] + $rule],
            'a provider that is no text' => [['key' => 'k', 'provider' => 5] + $rule],
            'no category' => [['key' => 'k', 'category' => null] + $rule],
        ];
    }

    public function testRulesThatAreNoListRefuseTheBody(): void
    {
        $this->expectException(InvalidWizardRequestException::class);

        $this->edits()->rules(['rules' => ['a' => []]]);
    }

    private function edits(): BlockingEdits
    {
        return new BlockingEdits(new RuleKinds());
    }
}
