<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule;

use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;
use Hryvinskyi\CookieConsent\Api\Data\ContributedRuleRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceStatus;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Data\TagManagement;
use Hryvinskyi\CookieConsent\Model\Rule\ContributedRules;
use Hryvinskyi\CookieConsent\Model\Rule\ManagedRows;
use Hryvinskyi\CookieConsent\Model\Rule\RuleCollector;
use Hryvinskyi\CookieConsent\Model\Rule\SourceDescriber;
use Hryvinskyi\CookieConsent\Model\Rule\TagManagementSources;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleDataFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleSourceFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\ContributedRuleRowFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\DescribingRuleSourceFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PhraseTranslatorFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyCategoryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleEntryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleSourceDescriptionFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontPolicyFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\StorefrontStoresFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TagManagementSourceFake;
use PHPUnit\Framework\TestCase;

/**
 * The contributed sources described for every store view: the same rows merged, differing rows listing their store
 * views, a source without a description shown from its rules, the stored rules and a failing source left out, and
 * the module that manages a row's tags named on it
 */
class ContributedRulesTest extends TestCase
{
    /**
     * @var LoggerFake
     */
    private LoggerFake $logger;

    protected function setUp(): void
    {
        $this->logger = new LoggerFake();
    }

    public function testADescriptionThatIsTheSameInEveryStoreViewIsOneRow(): void
    {
        $held = $this->description(RuleSourceStatus::HeldBack, 'marketing', 'Held back until marketing.');
        $rows = $this->contributedRules(
            ['video' => new DescribingRuleSourceFake('video', [1 => $held, 2 => $held, 3 => $held])],
            [1, 2, 3]
        )->describeAll();

        self::assertCount(1, $rows);
        self::assertSame(
            [
                'source' => 'video',
                'label' => 'Video tags',
                'status' => 'held_back',
                'category' => 'marketing',
                'reason' => 'Held back until marketing.',
                'addresses' => ['video.example.com'],
                'how' => 'How video tags work.',
                'stores' => [1, 2, 3],
                'every' => true,
                'managedBy' => '',
                'managedNote' => '',
            ],
            $this->summary($rows[0])
        );
    }

    public function testDescriptionsThatDifferListTheStoreViewsTheyApplyTo(): void
    {
        $held = $this->description(RuleSourceStatus::HeldBack, 'marketing', 'Held back until marketing.');
        $passed = $this->description(RuleSourceStatus::PassedThrough, '', 'Told the choice.');
        $rows = $this->contributedRules(
            ['video' => new DescribingRuleSourceFake('video', [1 => $held, 2 => $passed, 3 => $held])],
            [1, 2, 3]
        )->describeAll();

        self::assertSame(
            [['held_back', [1, 3], false], ['passed_through', [2], false]],
            array_map(
                static fn (ContributedRuleRowInterface $row): array => [
                    $row->getStatus()->value,
                    $row->getStoreIds(),
                    $row->appliesToEveryStoreView(),
                ],
                $rows
            )
        );
    }

    public function testASourceWithoutADescriptionIsShownFromItsRules(): void
    {
        $patterns = new RulePatternFactoryFake();
        $rules = new BlockingRuleDataFactoryFake();
        $rows = $this->contributedRules([
            'plain' => new BlockingRuleSourceFake('plain', [
                $rules->create($patterns->create(RuleTarget::ScriptSrc, 'ads.example.com'), 'marketing', 'Ads'),
                $rules->create($patterns->create(RuleTarget::ScriptInline, 'ads.push('), 'statistics', 'Ads'),
                $rules->create($patterns->create(RuleTarget::ScriptSrc, 'ads.example.com/x'), 'marketing', 'Ads'),
            ]),
            'idle' => new BlockingRuleSourceFake('idle', []),
        ], [1, 2])->describeAll();

        self::assertSame(
            [
                'source' => 'plain',
                'label' => 'plain',
                'status' => 'held_back',
                'category' => 'marketing',
                'reason' => '',
                'addresses' => ['ads.example.com', 'ads.push(', 'ads.example.com/x'],
                'how' => '',
                'stores' => [1, 2],
                'every' => true,
                'managedBy' => '',
                'managedNote' => '',
            ],
            $this->summary($rows[0])
        );
        self::assertSame(['idle', 'off', '', []], [
            $rows[1]->getLabel(),
            $rows[1]->getStatus()->value,
            $rows[1]->getCategoryCode(),
            $rows[1]->getAddresses(),
        ]);
    }

    public function testTheStoredRulesAFailingSourceAndASourceLeftOutOfTheRuleSetAreNotRows(): void
    {
        $held = $this->description(RuleSourceStatus::HeldBack, 'marketing', 'Held back.');
        $rows = $this->contributedRules([
            'stored' => new BlockingRuleSourceFake('stored', []),
            'broken' => new DescribingRuleSourceFake('broken', [1 => $held]),
            'throwing' => new BlockingRuleSourceFake('throwing', [], new \RuntimeException('No rules today.')),
            'bad code' => new BlockingRuleSourceFake('Bad Code', []),
            'video' => new DescribingRuleSourceFake('video', [1 => $held, 2 => $held]),
            'again' => new BlockingRuleSourceFake('video', []),
        ], [1, 2])->describeAll();

        self::assertSame(['video'], array_map(
            static fn (ContributedRuleRowInterface $row): string => $row->getSourceCode(),
            $rows
        ));
        self::assertSame(
            ['broken', 'throwing', 'Bad Code', 'video'],
            array_map(static fn (array $record): mixed => $record['context']['source'] ?? null, $this->logger->records)
        );
    }

    public function testARowCoveringAManagedHostCarriesTheManagingModulesLabelAndNote(): void
    {
        $held = $this->description(RuleSourceStatus::HeldBack, 'marketing', 'Held back.', ['www.example-tags.net']);
        $management = new TagManagement(['www.example-tags.net'], 'Tag loader', 'The tag loader passes the choice on.');
        $rows = $this->contributedRules(
            ['tags' => new DescribingRuleSourceFake('tags', [1 => $held, 2 => $held])],
            [1, 2],
            ['loader' => new TagManagementSourceFake([1 => $management, 2 => $management])]
        )->describeAll();

        self::assertCount(1, $rows);
        self::assertSame('Tag loader', $rows[0]->getManagedBy());
        self::assertSame('The tag loader passes the choice on.', $rows[0]->getManagedNote());
        self::assertTrue($rows[0]->appliesToEveryStoreView());
    }

    public function testTwoStoreViewsThatDifferOnlyInTheManagedLabelAreNotMerged(): void
    {
        $held = $this->description(RuleSourceStatus::HeldBack, 'marketing', 'Held back.', ['www.example-tags.net']);
        $rows = $this->contributedRules(
            ['tags' => new DescribingRuleSourceFake('tags', [1 => $held, 2 => $held, 3 => $held])],
            [1, 2, 3],
            ['loader' => new TagManagementSourceFake([
                1 => new TagManagement(['www.example-tags.net'], 'Tag loader'),
                2 => new TagManagement(['www.example-tags.net'], 'Another tag loader'),
            ])]
        )->describeAll();

        self::assertSame(
            [['Tag loader', [1]], ['Another tag loader', [2]], ['', [3]]],
            array_map(
                static fn (ContributedRuleRowInterface $row): array => [$row->getManagedBy(), $row->getStoreIds()],
                $rows
            )
        );
    }

    /**
     * @param list<string> $addresses
     */
    private function description(
        RuleSourceStatus $status,
        string $category,
        string $reason,
        array $addresses = ['video.example.com']
    ): RuleSourceDescriptionInterface {
        return (new RuleSourceDescriptionFactoryFake())->create(
            'Video tags',
            $status,
            $category,
            $reason,
            $addresses,
            'How video tags work.'
        );
    }

    /**
     * @param array<string, BlockingRuleSourceInterface> $sources
     * @param list<int> $storeIds
     * @param array<string, mixed> $managements
     */
    private function contributedRules(array $sources, array $storeIds, array $managements = []): ContributedRules
    {
        $policy = (new PolicyFactoryFake())->create(ConsentModel::OptIn, 1, 86400, [
            (new PolicyCategoryFactoryFake())->create('necessary', true, 'Necessary', 'About'),
        ]);

        return new ContributedRules(
            new RuleCollector(
                new StorefrontPolicyFake($policy),
                new PhraseTranslatorFake(),
                new RuleEntryFactoryFake(),
                new CategoryCodeGrammar(),
                new LoggerFake(),
                $sources
            ),
            new StorefrontStoresFake($storeIds),
            new SourceDescriber(new RuleSourceDescriptionFactoryFake()),
            new ManagedRows(new TagManagementSources(new LoggerFake(), $managements), new RulePatternFactoryFake()),
            new ContributedRuleRowFactoryFake(),
            new CategoryCodeGrammar(),
            $this->logger
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(ContributedRuleRowInterface $row): array
    {
        return [
            'source' => $row->getSourceCode(),
            'label' => $row->getLabel(),
            'status' => $row->getStatus()->value,
            'category' => $row->getCategoryCode(),
            'reason' => $row->getReason(),
            'addresses' => $row->getAddresses(),
            'how' => $row->getHowItWorks(),
            'stores' => $row->getStoreIds(),
            'every' => $row->appliesToEveryStoreView(),
            'managedBy' => $row->getManagedBy(),
            'managedNote' => $row->getManagedNote(),
        ];
    }
}
