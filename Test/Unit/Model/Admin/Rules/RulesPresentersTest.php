<?php
/**
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules;

use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\ContributedRowsPresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\HowItWorksLines;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleCategories;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleKinds;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleNaming;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RuleRowsPresenter;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\RulesListing;
use Hryvinskyi\CookieConsent\Model\Admin\Rules\UncoveredHostsPresenter;
use Hryvinskyi\CookieConsent\Model\Admin\StoreViewsInterface;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\Data\RuleActivity;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\Data\SeenAddress;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryRepositoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules\Fake\ActivityFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules\Fake\ContributedRulesFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules\Fake\RuleRepositoryScript;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules\Fake\UncoveredHostsFake;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Overview\Fake\CategoryOptionsFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake\StoreViewsFake;
use PHPUnit\Framework\TestCase;

/**
 * The Blocking rules page reads the stored rules with their activity, the contributed rows, the hosts without a rule
 * and the categories exactly as the data contract (`rules-data.json`) writes them, which the island's tests read as
 * the server's answers
 */
class RulesPresentersTest extends TestCase
{
    public function testTheRulesWithTheirActivityArePresentedAsTheContractsRows(): void
    {
        $activity = new ActivityFake(RulesFixture::activity());
        $presenter = $this->rows(RulesFixture::storedRules(), $activity);

        self::assertSame(RulesFixture::data('rules'), $presenter->rows(7));
        self::assertSame(7, $activity->asked);
    }

    public function testBothBasesAndEveryOriginCarryTheirWords(): void
    {
        $rows = $this->rows(RulesFixture::storedRules(), new ActivityFake(RulesFixture::activity()))->rows(7);

        self::assertSame(['visits', 'reports'], [$rows[0]['basis'], $rows[1]['basis']]);
        self::assertSame(['setup', 'observed', 'hand'], [$rows[0]['origin'], $rows[1]['origin'], $rows[2]['origin']]);
        self::assertSame(['script', 'embed', 'embed', 'script', 'inline'], array_column($rows, 'kind'));
    }

    public function testAStaleRuleCarriesTheHostThatProbablyReplacedItOrNone(): void
    {
        $rules = [
            new BlockingRuleFake(RuleTarget::ScriptSrc, 'a.example.net/x.js', 'statistics', 'With', true, 1),
            new BlockingRuleFake(RuleTarget::ScriptSrc, 'b.example.net/x.js', 'statistics', 'Without', true, 2),
        ];
        $activity = new ActivityFake([
            1 => new RuleActivity(1, 0, 0.0, ShareBasis::Visits, [], true, 'c.example.net'),
            2 => new RuleActivity(2, 0, 0.0, ShareBasis::Visits, [], true),
        ]);

        $rows = $this->rows($rules, $activity)->rows(7);

        self::assertSame([true, true], array_column($rows, 'stale'));
        self::assertSame(['c.example.net', null], array_column($rows, 'replacement'));
    }

    public function testARuleTheActivityDoesNotKnowIsOneThatHeldNothingBack(): void
    {
        $rows = $this->rows(
            [new BlockingRuleFake(RuleTarget::EmbedSrc, 'v.example.net/embed', 'marketing', 'New', true, 4)],
            new ActivityFake([])
        )->rows(7);

        self::assertSame(0, $rows[0]['heldBack']);
        self::assertSame(0.0, $rows[0]['share']);
        self::assertSame('visits', $rows[0]['basis']);
        self::assertFalse($rows[0]['stale']);
        self::assertSame([], $rows[0]['seen']);
    }

    public function testTheRowsAreOrderedByTheNameEachIsShownUnderWithoutRegardToLetterCaseThenById(): void
    {
        $rules = [
            new BlockingRuleFake(RuleTarget::ScriptSrc, 'z.example.net', 'marketing', 'beta', true, 1),
            new BlockingRuleFake(RuleTarget::ScriptSrc, 'a.example.net', 'marketing', '', true, 2),
            new BlockingRuleFake(RuleTarget::ScriptSrc, 'm.example.net', 'marketing', 'Alpha', true, 4),
            new BlockingRuleFake(RuleTarget::ScriptSrc, 'n.example.net', 'marketing', 'alpha', true, 3),
        ];

        $rows = $this->rows($rules, new ActivityFake([]))->rows(7);

        self::assertSame([2, 3, 4, 1], array_column($rows, 'id'), 'an empty name sorts as the first address');
    }

    public function testARuleWithoutANameIsShownUnderItsFirstAddress(): void
    {
        $naming = new RuleNaming();

        self::assertSame(
            'a.example.net',
            $naming->nameOf(new BlockingRuleFake(RuleTarget::ScriptSrc, 'a.example.net', 'marketing', '  '))
        );
        self::assertSame(
            'Named',
            $naming->nameOf(new BlockingRuleFake(RuleTarget::ScriptSrc, 'a.example.net', 'marketing', ' Named '))
        );
    }

    public function testEveryTargetHasItsKind(): void
    {
        $kinds = new RuleKinds();

        self::assertSame('script', $kinds->ofTarget(RuleTarget::ScriptSrc)->value);
        self::assertSame('embed', $kinds->ofTarget(RuleTarget::EmbedSrc)->value);
        self::assertSame('inline', $kinds->ofTarget(RuleTarget::ScriptInline)->value);
        foreach (RuleTarget::cases() as $target) {
            self::assertSame($target, $kinds->ofTarget($target)->target());
        }
    }

    public function testTheContributedRowsArePresentedAsTheContractsRowsWithTheStoreViewsByName(): void
    {
        $presenter = new ContributedRowsPresenter($this->storeViews());

        self::assertSame(RulesFixture::data('contributed'), $presenter->rows(RulesFixture::contributed()));
    }

    public function testAManagedRowCarriesItsModulesLabelAndAnUnmanagedRowsIsEmpty(): void
    {
        $rows = (new ContributedRowsPresenter($this->storeViews()))->rows(RulesFixture::contributed());

        self::assertSame(['Example data layer', '', ''], array_column($rows, 'managedBy'));
    }

    public function testARowThatAppliesToEveryStoreViewNamesNoneAndTheStoreViewsAreNotReadForIt(): void
    {
        $views = new class implements StoreViewsInterface {
            /**
             * @var int
             */
            public int $reads = 0;

            public function all(): array
            {
                ++$this->reads;

                return [];
            }

            public function defaultHome(): string
            {
                return '';
            }
        };
        $rows = array_slice(RulesFixture::contributed(), 0, 1);

        $presented = (new ContributedRowsPresenter($views))->rows($rows);

        self::assertSame([], $presented[0]['stores']);
        self::assertSame(0, $views->reads);
    }

    public function testAStoreViewTheListDoesNotKnowIsNamedByItsId(): void
    {
        $presenter = new ContributedRowsPresenter(new StoreViewsFake([]));

        self::assertSame(['2'], $presenter->rows(array_slice(RulesFixture::contributed(), 1, 1))[0]['stores']);
    }

    public function testTheSentencesAreEachSourcesOwnThenEachManagingModulesNoteEachOnce(): void
    {
        $lines = (new HowItWorksLines())->of(RulesFixture::contributed());

        self::assertSame(RulesFixture::data('howItWorks'), $lines);
        self::assertSame($lines, (new HowItWorksLines())->of(array_merge(
            RulesFixture::contributed(),
            RulesFixture::contributed()
        )));
        self::assertSame([], (new HowItWorksLines())->of([]));
    }

    public function testTheHostsWithoutARuleArePresentedAsTheContractsHosts(): void
    {
        $hosts = new UncoveredHostsFake(RulesFixture::uncovered());

        self::assertSame(RulesFixture::data('uncovered'), (new UncoveredHostsPresenter($hosts))->rows(7));
        self::assertSame(7, $hosts->asked);
    }

    public function testTheCategoriesAreThoseOfTheCategoryListNamedAsTheAdminReadsThem(): void
    {
        self::assertSame(RulesFixture::data('categories'), $this->categories()->all());
    }

    public function testACategoryTheOptionsDoNotNameIsNamedByItsCode(): void
    {
        $categories = new RuleCategories(
            new CategoryRepositoryFake(RulesFixture::categories()),
            new CategoryOptionsFake(['marketing' => 'Marketing'])
        );

        self::assertSame(
            ['necessary', 'preferences', 'statistics', 'Marketing'],
            array_column($categories->all(), 'name')
        );
    }

    public function testTheListingCarriesEveryPartOfTheContractAndTheStalePeriod(): void
    {
        $uncovered = new UncoveredHostsFake(RulesFixture::uncovered());
        $activity = new ActivityFake(RulesFixture::activity());
        $listing = new RulesListing(
            $this->rows(RulesFixture::storedRules(), $activity),
            new ContributedRulesFake(RulesFixture::contributed()),
            new ContributedRowsPresenter($this->storeViews()),
            new HowItWorksLines(),
            new UncoveredHostsPresenter($uncovered),
            $this->categories()
        );

        $expected = RulesFixture::data();
        unset($expected['links']);

        self::assertSame($expected, $listing->of());
        self::assertSame([RulesListing::DAYS, RulesListing::DAYS], [$activity->asked, $uncovered->asked]);
    }

    /**
     * @param list<BlockingRuleFake> $rules
     */
    private function rows(array $rules, ActivityFake $activity): RuleRowsPresenter
    {
        return new RuleRowsPresenter(new RuleRepositoryScript($rules), $activity, new RuleNaming(), new RuleKinds());
    }

    private function storeViews(): StoreViewsFake
    {
        return new StoreViewsFake([
            ['id' => 1, 'name' => 'English', 'website' => 'Main', 'locale' => 'en_US'],
            ['id' => 2, 'name' => 'German', 'website' => 'Main', 'locale' => 'de_DE'],
        ]);
    }

    private function categories(): RuleCategories
    {
        return new RuleCategories(
            new CategoryRepositoryFake(RulesFixture::categories()),
            new CategoryOptionsFake(RulesFixture::categoryNames())
        );
    }
}
