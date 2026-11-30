<?php
/**
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidWizardRequestException;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRulePatternException;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleReason;
use Hryvinskyi\CookieConsent\Api\Exception\BlockingRuleException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternReason;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\ContributedRowsPresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\HowItWorksLines;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleCategories;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleKinds;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleNaming;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleRowsPresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RulesListing;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RulesRequest;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleWrites;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\UncoveredHostsPresenter;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules\Fake\ActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules\Fake\ContributedRulesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules\Fake\RuleFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules\Fake\RuleRepositoryScript;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules\Fake\UncoveredHostsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Overview\Fake\CategoryOptionsFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake\StoreViewsFake;
use PHPUnit\Framework\TestCase;

/**
 * The Blocking rules page's writes: a rule is added with several addresses and the origin the page names, a stored
 * rule is changed without its kind, origin or provider ever changing, a switch and a category change go through the
 * stored rule, a delete is answered whether the rule was there or not; a refusal of the rules of a rule is part of the
 * answer, with the address it is about, the grammar's reason and, for an address another rule has, that rule's name
 */
class RuleWritesTest extends TestCase
{
    /**
     * @var RuleRepositoryScript
     */
    private RuleRepositoryScript $rules;

    protected function setUp(): void
    {
        $this->rules = new RuleRepositoryScript([
            new BlockingRuleFake(RuleTarget::ScriptSrc, 'static.example.net/a.js', 'statistics', 'Analytics', true, 3),
            new BlockingRuleFake(RuleTarget::EmbedSrc, 'video.example.net/embed', 'marketing', '', true, 5),
            (new BlockingRuleFake(
                RuleTarget::ScriptInline,
                'exampleLayer',
                'marketing',
                'Layer',
                true,
                9,
                RuleOrigin::Setup
            ))->withPatterns(['exampleLayer', 'exampleTrack(']),
        ]);
    }

    public function testASaveAddsARuleWithThreeAddressesTheCategoryAndTheOriginByHand(): void
    {
        $answer = $this->writes()->save(
            $this->body(['patterns' => ['a.example.net', 'b.example.net', 'c.example.net']])
        );

        self::assertNull($answer['refused']);
        $stored = $this->rules->getById((int) $answer['id']);
        self::assertSame(['a.example.net', 'b.example.net', 'c.example.net'], $stored->getPatterns());
        self::assertSame('marketing', $stored->getCategoryCode());
        self::assertSame(RuleOrigin::Hand, $stored->getOrigin());
        self::assertTrue($stored->isActive());
        self::assertContains($answer['id'], array_column($answer['rules'], 'id'), 'the answer lists the rule written');
    }

    public function testARuleOpenedFromAHostIsStoredWithTheObservedOrigin(): void
    {
        $answer = $this->writes()->save($this->body(['origin' => 'observed']));

        self::assertSame(RuleOrigin::Observed, $this->rules->getById((int) $answer['id'])->getOrigin());
    }

    public function testAnEmbedIsStoredWithItsPlaceholderAndATitle(): void
    {
        $answer = $this->writes()->save(
            $this->body(['kind' => 'embed', 'placeholder' => false, 'title' => 'Example video'])
        );

        $stored = $this->rules->getById((int) $answer['id']);
        self::assertSame(RuleTarget::EmbedSrc, $stored->getTarget());
        self::assertFalse($stored->hasPlaceholder());
        self::assertSame('Example video', $stored->getPlaceholderTitle());
    }

    public function testAScriptKeepsItsPlaceholderAsTheRuleHasItAndNeverTakesATitle(): void
    {
        $answer = $this->writes()->save($this->body(['placeholder' => false, 'title' => 'Ignored']));

        $stored = $this->rules->getById((int) $answer['id']);
        self::assertTrue($stored->hasPlaceholder());
        self::assertSame('', $stored->getPlaceholderTitle());
    }

    public function testASaveOfAStoredRuleChangesItsNameAddressesAndCategoryButNeverItsKindOriginOrProvider(): void
    {
        $answer = $this->writes()->save($this->body([
            'id' => 3,
            'name' => 'Renamed',
            'patterns' => ['static.example.net/b.js', '*.example.org'],
            'category' => 'marketing',
            'origin' => 'observed',
        ]));

        self::assertNull($answer['refused']);
        self::assertSame(3, $answer['id']);
        $rule = $this->rules->getById(3);
        self::assertSame('Renamed', $rule->getLabel());
        self::assertSame(['static.example.net/b.js', '*.example.org'], $rule->getPatterns());
        self::assertSame('marketing', $rule->getCategoryCode());
        self::assertSame(RuleOrigin::Hand, $rule->getOrigin());
        self::assertSame(RuleTarget::ScriptSrc, $rule->getTarget());
    }

    public function testAnInlineScriptRuleIsSavedWithItsFragments(): void
    {
        $answer = $this->writes()->save(
            $this->body(['id' => 9, 'kind' => 'inline', 'patterns' => ['exampleTrack(', 'window.dl =']])
        );

        self::assertNull($answer['refused']);
        self::assertSame(['exampleTrack(', 'window.dl ='], $this->rules->getById(9)->getPatterns());
        self::assertSame(RuleOrigin::Setup, $this->rules->getById(9)->getOrigin());
    }

    public function testASaveThatNamesAnotherKindThanTheStoredOneIsRefusedAsATargetChange(): void
    {
        $answer = $this->writes()->save($this->body(['id' => 3, 'kind' => 'embed']));

        self::assertSame('target_changed', $this->reasonOf($answer));
        self::assertSame(RuleTarget::ScriptSrc, $this->rules->getById(3)->getTarget());
        self::assertSame([], $this->rules->saved);
    }

    public function testASaveOfARuleThatIsNotStoredIsRefusedAsUnknown(): void
    {
        $answer = $this->writes()->save($this->body(['id' => 77]));

        self::assertSame(RuleWrites::UNKNOWN_RULE, $this->reasonOf($answer));
        self::assertNull($answer['id']);
    }

    public function testAnAddressAnotherRuleHasIsRefusedWithThatRulesNameAndTheAddress(): void
    {
        $this->rules->refuseNext = new BlockingRulePatternException(
            BlockingRuleReason::PatternTaken,
            'Static.Example.net/a.js',
            3
        );

        $answer = $this->writes()->save($this->body(['patterns' => ['Static.Example.net/a.js']]));

        self::assertSame(
            [
                'reason' => 'pattern_taken',
                'pattern' => 'Static.Example.net/a.js',
                'patternReason' => null,
                'holder' => ['id' => 3, 'name' => 'Analytics'],
            ],
            $answer['refused']
        );
        self::assertNull($answer['id']);
    }

    public function testAHolderWithoutANameIsNamedByItsFirstAddress(): void
    {
        $this->rules->refuseNext = new BlockingRulePatternException(
            BlockingRuleReason::PatternTaken,
            'video.example.net/embed',
            5
        );

        $answer = $this->writes()->save($this->body());

        self::assertSame(['id' => 5, 'name' => 'video.example.net/embed'], $answer['refused']['holder'] ?? null);
    }

    public function testAHolderThatIsGoneIsNotNamed(): void
    {
        $this->rules->refuseNext = new BlockingRulePatternException(
            BlockingRuleReason::PatternTaken,
            'gone.example.net',
            404
        );

        $answer = $this->writes()->save($this->body());

        self::assertSame(
            ['reason' => 'pattern_taken', 'pattern' => 'gone.example.net', 'patternReason' => null, 'holder' => null],
            $answer['refused']
        );
    }

    public function testAnAddressOutsideTheGrammarIsRefusedWithTheGrammarsReason(): void
    {
        $this->rules->refuseNext = new BlockingRulePatternException(
            BlockingRuleReason::PatternInvalid,
            'bad host',
            0,
            new InvalidPatternException(InvalidPatternReason::Host)
        );

        $answer = $this->writes()->save($this->body(['patterns' => ['bad host']]));

        self::assertSame(
            ['reason' => 'pattern_invalid', 'pattern' => 'bad host', 'patternReason' => 'host', 'holder' => null],
            $answer['refused']
        );
    }

    public function testARefusalAboutNoSingleAddressNamesNone(): void
    {
        $this->rules->refuseNext = new BlockingRuleException(BlockingRuleReason::CategoryUnknown);

        $answer = $this->writes()->save($this->body(['category' => 'gone']));

        self::assertSame(
            ['reason' => 'category_unknown', 'pattern' => '', 'patternReason' => null, 'holder' => null],
            $answer['refused']
        );
    }

    public function testEveryRefusalStillAnswersTheListing(): void
    {
        $this->rules->refuseNext = new BlockingRuleException(BlockingRuleReason::PatternsEmpty);

        $answer = $this->writes()->save($this->body(['patterns' => []]));

        self::assertSame([3, 9, 5], array_column($answer['rules'], 'id'), 'by the name each is shown under');
        self::assertSame(7, $answer['days']);
    }

    public function testASwitchStoresTheRuleOnOrOff(): void
    {
        $off = $this->writes()->toggle(['id' => 3, 'on' => false]);

        self::assertNull($off['refused']);
        self::assertFalse($this->rules->getById(3)->isActive());
        self::assertSame([false, true, true], array_column($off['rules'], 'active'));

        $this->writes()->toggle(['id' => 3, 'on' => true]);
        self::assertTrue($this->rules->getById(3)->isActive());
    }

    public function testASwitchOfARuleThatIsNotStoredIsRefusedAsUnknown(): void
    {
        $answer = $this->writes()->toggle(['id' => 77, 'on' => true]);

        self::assertSame(RuleWrites::UNKNOWN_RULE, $this->reasonOf($answer));
    }

    public function testACategoryChangeStoresTheCategory(): void
    {
        $answer = $this->writes()->category(['id' => 3, 'category' => 'preferences']);

        self::assertNull($answer['refused']);
        self::assertSame('preferences', $this->rules->getById(3)->getCategoryCode());
    }

    public function testACategoryChangeTheRulesRefuseIsAnswered(): void
    {
        $this->rules->refuseNext = new BlockingRuleException(BlockingRuleReason::CategoryUnknown);

        $answer = $this->writes()->category(['id' => 3, 'category' => 'gone']);

        self::assertSame('category_unknown', $this->reasonOf($answer));
        self::assertSame([], $this->rules->saved);
    }

    public function testADeleteRemovesTheRuleAndAnswersTheListingWithoutIt(): void
    {
        $answer = $this->writes()->delete(['id' => 5]);

        self::assertNull($answer['refused']);
        self::assertNull($answer['id']);
        self::assertSame([3, 9], array_column($answer['rules'], 'id'));
    }

    public function testADeleteOfARuleThatIsGoneIsRefusedAsUnknown(): void
    {
        self::assertSame(RuleWrites::UNKNOWN_RULE, $this->reasonOf($this->writes()->delete(['id' => 77])));
    }

    public function testABodyOfTheWrongShapeIsRefusedBeforeAnythingIsStored(): void
    {
        $this->expectException(InvalidWizardRequestException::class);

        try {
            $this->writes()->save(['kind' => 'script']);
        } finally {
            self::assertSame([], $this->rules->saved);
        }
    }

    /**
     * @param array<string, mixed> $answer
     */
    private function reasonOf(array $answer): ?string
    {
        $refused = $answer['refused'] ?? null;

        return is_array($refused) && is_string($refused['reason'] ?? null) ? $refused['reason'] : null;
    }

    /**
     * A body that adds a script waiting for marketing, with the changes given
     *
     * @param array<string, mixed> $change
     * @return array<string, mixed>
     */
    private function body(array $change = []): array
    {
        return $change + [
            'kind' => 'script',
            'name' => 'New rule',
            'patterns' => ['new.example.net'],
            'category' => 'marketing',
            'placeholder' => true,
            'title' => '',
        ];
    }

    private function writes(): RuleWrites
    {
        $naming = new RuleNaming();
        $kinds = new RuleKinds();
        $listing = new RulesListing(
            new RuleRowsPresenter($this->rules, new ActivityFake([]), $naming, $kinds),
            new ContributedRulesFake([]),
            new ContributedRowsPresenter(new StoreViewsFake([])),
            new HowItWorksLines(),
            new UncoveredHostsPresenter(new UncoveredHostsFake([])),
            new RuleCategories(
                new CategoryRepositoryFake(RulesFixture::categories()),
                new CategoryOptionsFake(RulesFixture::categoryNames())
            )
        );

        return new RuleWrites($this->rules, new RuleFactoryFake(), new RulesRequest(), $listing, $naming, $kinds);
    }
}
