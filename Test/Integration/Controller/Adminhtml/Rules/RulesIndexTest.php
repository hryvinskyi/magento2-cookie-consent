<?php
/**
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Rules;

use Hryvinskyi\CookieConsent\Api\BlockingRuleFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleRepositoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;
use Hryvinskyi\CookieConsent\Api\TagManagementFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TagManagementSourceInterface;
use Hryvinskyi\CookieConsent\Model\Rule\ContributedRules;
use Hryvinskyi\CookieConsent\Model\Rule\ManagedRows;
use Hryvinskyi\CookieConsent\Model\Rule\RuleCollector;
use Hryvinskyi\CookieConsent\Model\Rule\StoredRuleSource;
use Hryvinskyi\CookieConsent\Model\Rule\TagManagementSources;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Fixture\DescribedRuleSource;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The Blocking rules page, rendered by the real admin: the header and the module navigation with Blocking rules
 * current, and the island's document with the rules a merchant stored and what each held back, the rows other modules
 * contribute (one that describes itself, one whose tags a registered module loads), the categories, the sentences of
 * *How it works*, the endpoints, and the links only an admin who may open those pages gets
 *
 * The parent class adds the access tests for the page's resource. The island's built file is not run here.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class RulesIndexTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const PAGE = 'backend/cookieconsent/rules/index';
    private const ISLAND = 'cookie-consent-rules';
    private const ENDPOINTS = ['list', 'save', 'toggle', 'category', 'delete'];

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::rules';

    /**
     * @var string
     */
    protected $uri = self::PAGE;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_GET;

    /**
     * Put the container's own rule sources and tag managements back
     *
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $replaced = [RuleCollector::class, TagManagementSources::class, ManagedRows::class, ContributedRules::class];
        foreach ($replaced as $service) {
            $this->testObjectManager()->removeSharedInstance($service);
        }
        parent::tearDown();
    }

    public function testThePagePrintsTheHeaderTheNavigationAndTheIslandWithItsFirstState(): void
    {
        $id = $this->store('Hosted video', RuleTarget::EmbedSrc, 'video.example.net/embed', 'marketing');

        $this->follow(self::PAGE);

        $html = (string) $this->httpResponse()->getBody();
        self::assertSame(200, $this->httpResponse()->getHttpResponseCode());
        $xpath = $this->parse($html);
        self::assertSame(
            'Blocking rules',
            trim($this->text($xpath, '//header[@class="cookie-consent-admin__header"]//h1'))
        );
        $current = $this->element($xpath, '//nav[contains(@class,"hui-modnav")]/a[@aria-current="page"]');
        self::assertStringContainsString('Blocking rules', $current->textContent);
        $root = $this->element($xpath, '//div[@data-role="' . self::ISLAND . '"]');
        self::assertNotSame('', $root->getAttribute('data-failed-text'));

        $page = $this->at($this->document($xpath), 'page');
        self::assertIsArray($page);
        foreach (self::ENDPOINTS as $name) {
            self::assertIsString($this->at($page, 'urls', $name), $name);
        }
        self::assertIsString($this->at($page, 'phrases', 'rules.add'));
        self::assertIsString($this->at($page, 'phrases', 'rules.refused.pattern_taken'));
        $rules = array_column((array) $this->at($page, 'data', 'rules'), null, 'id');
        self::assertSame('Hosted video', $this->at($rules, $id, 'label'));
        self::assertSame('embed', $this->at($rules, $id, 'kind'));
        self::assertSame(['video.example.net/embed'], $this->at($rules, $id, 'patterns'));
        self::assertSame('hand', $this->at($rules, $id, 'origin'));
        self::assertIsInt($this->at($rules, $id, 'createdAt'));
        self::assertSame(0, $this->at($rules, $id, 'heldBack'));
        self::assertContains($this->at($rules, $id, 'basis'), ['visits', 'reports']);
        self::assertContains('necessary', array_column((array) $this->at($page, 'data', 'categories'), 'code'));
        self::assertSame(7, $this->at($page, 'data', 'days'));
        self::assertSame(30, $this->at($page, 'data', 'staleDays'));
        self::assertIsArray($this->at($page, 'data', 'uncovered'));
        self::assertIsString($this->at($page, 'data', 'links', 'setup'));
        self::assertIsString($this->at($page, 'data', 'links', 'observed'));
        self::assertStringContainsString('Hryvinskyi_CookieConsent/js/admin-pages/rules', $html);
    }

    public function testASourceThatDescribesItselfAndAModuleThatManagesTagsAreInTheDocumentInTheirOwnWords(): void
    {
        $objectManager = $this->testObjectManager();
        $objectManager->addSharedInstance(
            $objectManager->create(RuleCollector::class, ['sources' => [
                'stored' => $objectManager->get(StoredRuleSource::class),
                DescribedRuleSource::CODE => $objectManager->create(DescribedRuleSource::class),
            ]]),
            RuleCollector::class
        );
        $managements = $objectManager->get(TagManagementFactoryInterface::class);
        self::assertInstanceOf(TagManagementFactoryInterface::class, $managements);
        $objectManager->addSharedInstance(
            $objectManager->create(TagManagementSources::class, [
                'sources' => ['example' => new class ($managements) implements TagManagementSourceInterface {
                    public function __construct(private readonly TagManagementFactoryInterface $managements)
                    {
                    }

                    public function forStore(int $storeId): TagManagementInterface
                    {
                        return $this->managements->create(
                            [DescribedRuleSource::HOST],
                            'Example data layer',
                            'Its tags load through that module.'
                        );
                    }
                }],
            ]),
            TagManagementSources::class
        );
        $objectManager->removeSharedInstance(ManagedRows::class);
        $objectManager->removeSharedInstance(ContributedRules::class);

        $this->follow(self::PAGE);

        $page = $this->at($this->document($this->parse((string) $this->httpResponse()->getBody())), 'page', 'data');
        $rows = array_column((array) $this->at($page, 'contributed'), null, 'source');
        self::assertSame('Example tags', $this->at($rows, DescribedRuleSource::CODE, 'label'));
        self::assertSame('held_back', $this->at($rows, DescribedRuleSource::CODE, 'status'));
        self::assertSame('marketing', $this->at($rows, DescribedRuleSource::CODE, 'category'));
        self::assertSame([DescribedRuleSource::HOST], $this->at($rows, DescribedRuleSource::CODE, 'addresses'));
        self::assertSame([], $this->at($rows, DescribedRuleSource::CODE, 'stores'), 'it applies to every store view');
        self::assertSame('Example data layer', $this->at($rows, DescribedRuleSource::CODE, 'managedBy'));
        self::assertSame(
            ['Example tags wait for marketing.', 'Its tags load through that module.'],
            $this->at($page, 'howItWorks')
        );
    }

    public function testAnAdminWhoMayNotOpenTheWizardOrObservedGetsNoLinkToThem(): void
    {
        $this->denyRules(['Hryvinskyi_CookieConsent::setup', 'Hryvinskyi_CookieConsent::observed']);

        $this->follow(self::PAGE);

        $page = $this->at($this->document($this->parse((string) $this->httpResponse()->getBody())), 'page');
        self::assertNull($this->at($page, 'data', 'links', 'setup'));
        self::assertNull($this->at($page, 'data', 'links', 'observed'));
    }

    /**
     * Store a rule of the merchant's own and answer its id
     *
     * @param string $label
     * @param RuleTarget $target
     * @param string $pattern
     * @param string $category
     * @return int
     */
    private function store(string $label, RuleTarget $target, string $pattern, string $category): int
    {
        $factory = $this->testObjectManager()->get(BlockingRuleFactoryInterface::class);
        self::assertInstanceOf(BlockingRuleFactoryInterface::class, $factory);
        $repository = $this->testObjectManager()->get(BlockingRuleRepositoryInterface::class);
        self::assertInstanceOf(BlockingRuleRepositoryInterface::class, $repository);

        return (int) $repository->save($factory->create($target, $pattern, $category, $label))->getId();
    }

    private function document(\DOMXPath $xpath): mixed
    {
        return json_decode($this->text($xpath, '//script[@data-role="' . self::ISLAND . '-config"]'), true);
    }

    private function parse(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        $errors = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($errors);

        return new \DOMXPath($document);
    }

    private function element(\DOMXPath $xpath, string $query): \DOMElement
    {
        $nodes = $xpath->query($query);
        self::assertInstanceOf(\DOMNodeList::class, $nodes);
        $node = $nodes->item(0);
        self::assertInstanceOf(\DOMElement::class, $node, $query);

        return $node;
    }

    private function text(\DOMXPath $xpath, string $query): string
    {
        return $this->element($xpath, $query)->textContent;
    }
}
