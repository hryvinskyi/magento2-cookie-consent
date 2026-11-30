<?php
/**
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Rules;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The Blocking rules page's writes through the real admin, as the island sends them
 *
 * A rule is added with three addresses and the origin the page names, an address another rule has is refused naming
 * that rule, an address outside the grammar names the grammar's reason, a switch and a category change go through the
 * stored rule, a delete removes it and answers the list without it; every answer is the listing after the write. A
 * write without the form key is refused before it runs. The parent class adds the access tests for the rules
 * resource, on the save endpoint.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class RuleWritesTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const SAVE = 'backend/cookieconsent/rules/save';
    private const TOGGLE = 'backend/cookieconsent/rules/toggle';
    private const CATEGORY = 'backend/cookieconsent/rules/category';
    private const DELETE = 'backend/cookieconsent/rules/delete';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::rules';

    /**
     * @var string
     */
    protected $uri = self::SAVE;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_POST;

    /**
     * Send requests the way the browser does, the parent's access tests included
     *
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->askAsTheBrowser(HttpRequest::METHOD_POST, $this->body());
    }

    public function testASaveAddsARuleWithThreeAddressesAndTheListingAfterItCarriesIt(): void
    {
        $answer = $this->post(self::SAVE, $this->body([
            'name' => 'Example tags',
            'patterns' => ['tags-one.example.net', 'tags-two.example.net/js', '*.tags-three.example.net'],
            'category' => 'statistics',
        ]));

        self::assertNull($answer['refused']);
        $id = $answer['id'];
        self::assertIsInt($id);
        $stored = $this->rules()->getById($id);
        self::assertSame(
            ['tags-one.example.net', 'tags-two.example.net/js', '*.tags-three.example.net'],
            $stored->getPatterns()
        );
        self::assertSame('statistics', $stored->getCategoryCode());
        self::assertSame(RuleTarget::ScriptSrc, $stored->getTarget());
        self::assertSame(RuleOrigin::Hand, $stored->getOrigin());
        self::assertTrue($stored->isActive());
        $rows = array_column((array) $answer['rules'], null, 'id');
        self::assertSame('Example tags', $this->at($rows, $id, 'label'));
        self::assertSame(
            ['tags-one.example.net', 'tags-two.example.net/js', '*.tags-three.example.net'],
            $this->at($rows, $id, 'patterns')
        );
    }

    public function testARuleOpenedFromAHostIsStoredWithTheObservedOrigin(): void
    {
        $answer = $this->post(self::SAVE, $this->body(['origin' => 'observed', 'patterns' => ['seen.example.net']]));

        $id = $answer['id'];
        self::assertIsInt($id);
        self::assertSame(RuleOrigin::Observed, $this->rules()->getById($id)->getOrigin());
    }

    public function testAnEmbedKeepsItsPlaceholderSettings(): void
    {
        $answer = $this->post(self::SAVE, $this->body([
            'kind' => 'embed',
            'patterns' => ['video.example.net/embed'],
            'placeholder' => false,
            'title' => 'Example video',
        ]));

        $id = $answer['id'];
        self::assertIsInt($id);
        $stored = $this->rules()->getById($id);
        self::assertSame(RuleTarget::EmbedSrc, $stored->getTarget());
        self::assertFalse($stored->hasPlaceholder());
        self::assertSame('Example video', $stored->getPlaceholderTitle());
    }

    public function testASaveOfAStoredRuleChangesItWithoutChangingItsKindOrOrigin(): void
    {
        $id = $this->store('Analytics', 'static.example.net/a.js');

        $answer = $this->post(self::SAVE, $this->body([
            'id' => $id,
            'name' => 'Analytics v2',
            'patterns' => ['static.example.net/b.js', 'static.example.org'],
            'category' => 'marketing',
            'origin' => 'observed',
        ]));

        self::assertNull($answer['refused']);
        $stored = $this->rules()->getById($id);
        self::assertSame('Analytics v2', $stored->getLabel());
        self::assertSame(['static.example.net/b.js', 'static.example.org'], $stored->getPatterns());
        self::assertSame('marketing', $stored->getCategoryCode());
        self::assertSame(RuleOrigin::Hand, $stored->getOrigin());
    }

    public function testASaveThatNamesAnotherKindThanTheStoredOneIsRefusedAsATargetChange(): void
    {
        $id = $this->store('Analytics', 'static.example.net/a.js');

        $answer = $this->post(self::SAVE, $this->body(['id' => $id, 'kind' => 'embed']));

        self::assertSame('target_changed', $this->at($answer, 'refused', 'reason'));
        self::assertSame(RuleTarget::ScriptSrc, $this->rules()->getById($id)->getTarget());
    }

    public function testAnAddressAnotherRuleHasIsRefusedNamingThatRule(): void
    {
        $holder = $this->store('Analytics', 'Static.Example.net/a.js');

        $answer = $this->post(self::SAVE, $this->body(['patterns' => ['static.example.net/a.js']]));

        self::assertNull($answer['id']);
        self::assertSame('pattern_taken', $this->at($answer, 'refused', 'reason'));
        self::assertSame('static.example.net/a.js', $this->at($answer, 'refused', 'pattern'));
        self::assertSame(['id' => $holder, 'name' => 'Analytics'], $this->at($answer, 'refused', 'holder'));
    }

    public function testAnAddressOutsideTheGrammarIsRefusedWithTheGrammarsReason(): void
    {
        $answer = $this->post(self::SAVE, $this->body(['patterns' => ['not a host']]));

        self::assertSame('pattern_invalid', $this->at($answer, 'refused', 'reason'));
        self::assertSame('not a host', $this->at($answer, 'refused', 'pattern'));
        self::assertIsString($this->at($answer, 'refused', 'patternReason'));
        self::assertNull($this->at($answer, 'refused', 'holder'));
    }

    public function testACategoryNoCategoryHasIsRefused(): void
    {
        $answer = $this->post(self::SAVE, $this->body(['category' => 'nowhere']));

        self::assertSame('category_unknown', $this->at($answer, 'refused', 'reason'));
    }

    public function testTheSameAddressTwiceAndNoAddressAreRefused(): void
    {
        $twice = $this->post(self::SAVE, $this->body(['patterns' => ['a.example.net', 'A.example.net']]));
        $none = $this->post(self::SAVE, $this->body(['patterns' => []]));

        self::assertSame('pattern_duplicate', $this->at($twice, 'refused', 'reason'));
        self::assertSame('patterns_empty', $this->at($none, 'refused', 'reason'));
    }

    public function testASaveOfARuleThatIsGoneIsRefusedAsUnknown(): void
    {
        $answer = $this->post(self::SAVE, $this->body(['id' => 987654]));

        self::assertSame('unknown_rule', $this->at($answer, 'refused', 'reason'));
    }

    public function testAnInlineScriptIsNotAdded(): void
    {
        self::assertSame(['error' => 'kind'], $this->post(self::SAVE, $this->body(['kind' => 'inline']), 400));
    }

    public function testABodyOfTheWrongShapeIsRefusedWithAReason(): void
    {
        self::assertSame(['error' => 'body'], $this->post(self::SAVE, ['kind' => 'script'], 400));
        self::assertSame(['error' => 'body'], $this->post(self::TOGGLE, ['id' => 1], 400));
        self::assertSame(['error' => 'body'], $this->post(self::CATEGORY, ['category' => 'marketing'], 400));
        self::assertSame(['error' => 'body'], $this->post(self::DELETE, [], 400));
    }

    public function testASwitchStoresTheRuleOffAndOnAgain(): void
    {
        $id = $this->store('Analytics', 'static.example.net/a.js');

        $off = $this->post(self::TOGGLE, ['id' => $id, 'on' => false]);
        self::assertNull($off['refused']);
        self::assertFalse($this->rules()->getById($id)->isActive());
        self::assertFalse($this->at(array_column((array) $off['rules'], null, 'id'), $id, 'active'));

        $this->post(self::TOGGLE, ['id' => $id, 'on' => true]);
        self::assertTrue($this->rules()->getById($id)->isActive());
    }

    public function testACategoryChangeStoresTheCategoryAndARefusedOneChangesNothing(): void
    {
        $id = $this->store('Analytics', 'static.example.net/a.js');

        $moved = $this->post(self::CATEGORY, ['id' => $id, 'category' => 'marketing']);
        $refused = $this->post(self::CATEGORY, ['id' => $id, 'category' => 'nowhere']);

        self::assertNull($moved['refused']);
        self::assertSame('category_unknown', $this->at($refused, 'refused', 'reason'));
        self::assertSame('marketing', $this->rules()->getById($id)->getCategoryCode());
    }

    public function testADeleteRemovesTheRuleAndAnswersTheListingWithoutIt(): void
    {
        $id = $this->store('Analytics', 'static.example.net/a.js');

        $answer = $this->post(self::DELETE, ['id' => $id]);

        self::assertNull($answer['refused']);
        self::assertNotContains($id, array_column((array) $answer['rules'], 'id'));
        $again = $this->post(self::DELETE, ['id' => $id]);
        self::assertSame('unknown_rule', $this->at($again, 'refused', 'reason'));
    }

    /**
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function writes(): array
    {
        return [
            'save' => [
                self::SAVE,
                ['kind' => 'script', 'name' => 'X', 'patterns' => ['x.example.net'], 'category' => 'marketing'],
            ],
            'toggle' => [self::TOGGLE, ['id' => 1, 'on' => false]],
            'category' => [self::CATEGORY, ['id' => 1, 'category' => 'marketing']],
            'delete' => [self::DELETE, ['id' => 1]],
        ];
    }

    /**
     * One refusal per test: the refusal renders the admin's denied page, whose layout loads once per test.
     *
     * @param array<string, mixed> $body
     */
    #[DataProvider('writes')]
    public function testAWriteWithoutTheFormKeyIsRefusedBeforeItRuns(string $path, array $body): void
    {
        $id = $this->store('Analytics', 'static.example.net/a.js');
        $before = $this->snapshot();

        $this->assertPostWithoutFormKeyIsRefused($path, $path === self::SAVE ? $body : ['id' => $id] + $body);

        self::assertSame($before, $this->snapshot());
    }

    /**
     * What a write could change of the stored rules
     *
     * @return array<int, array{string, bool, string, list<string>}>
     */
    private function snapshot(): array
    {
        $snapshot = [];
        foreach ($this->rules()->getList() as $rule) {
            $snapshot[(int) $rule->getId()] = [
                $rule->getLabel(),
                $rule->isActive(),
                $rule->getCategoryCode(),
                $rule->getPatterns(),
            ];
        }

        return $snapshot;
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
            'name' => 'Access',
            'patterns' => ['access.example.net'],
            'category' => 'marketing',
            'placeholder' => true,
            'title' => '',
        ];
    }

    /**
     * Store a script rule of the merchant's own and answer its id
     *
     * @param string $label
     * @param string $pattern
     * @return int
     */
    private function store(string $label, string $pattern): int
    {
        $factory = $this->testObjectManager()->get(BlockingRuleFactoryInterface::class);
        self::assertInstanceOf(BlockingRuleFactoryInterface::class, $factory);
        $rule = $factory->create(RuleTarget::ScriptSrc, $pattern, 'statistics', $label);
        self::assertInstanceOf(BlockingRuleInterface::class, $rule);

        return (int) $this->rules()->save($rule)->getId();
    }

    private function rules(): BlockingRuleRepositoryInterface
    {
        $repository = $this->testObjectManager()->get(BlockingRuleRepositoryInterface::class);
        self::assertInstanceOf(BlockingRuleRepositoryInterface::class, $repository);

        return $repository;
    }
}
