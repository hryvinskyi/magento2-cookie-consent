<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Overview;

use Hryvinskyi\CookieConsent\Controller\Adminhtml\Check\Latest as CheckLatest;
use Hryvinskyi\CookieConsent\Model\ResourceModel\StatTables;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Statistics\Fixture\StatisticsTables;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The Overview page, rendered by the real admin: the header and the module navigation above the island root, the
 * island's document with the store views, the links and the first numbers, and only the tabs the admin may open
 *
 * The parent class adds the access tests for the Overview's own resource. Decisions are seeded for today's UTC day
 * inside the test's isolating transaction, which takes them back. The island's built file is not run here.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class OverviewIndexTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const PAGE = 'backend/cookieconsent/overview/index';
    private const ISLAND = 'cookie-consent-overview';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::overview';

    /**
     * @var string
     */
    protected $uri = self::PAGE;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_GET;

    public function testThePagePrintsTheHeaderTheNavigationAndTheIslandWithItsFirstState(): void
    {
        $this->seedToday(['accept_all' => 6, 'custom' => 2, 'reject_all' => 2]);

        $this->follow(self::PAGE);

        $html = (string) $this->httpResponse()->getBody();
        self::assertSame(200, $this->httpResponse()->getHttpResponseCode());
        $xpath = $this->parse($html);
        self::assertSame('Overview', trim($this->text($xpath, '//header[@class="cookie-consent-admin__header"]//h1')));
        $root = $this->element($xpath, '//div[@data-role="' . self::ISLAND . '"]');
        self::assertStringContainsString('hui', $root->getAttribute('class'));
        self::assertNotSame('', $root->getAttribute('data-failed-text'));
        self::assertTrue(
            $xpath->evaluate(
                'count(//nav[contains(@class,"hui-modnav")]/following::div[@data-role="' . self::ISLAND . '"])'
            ) > 0,
            'the navigation is printed above the island'
        );
        $current = $this->element($xpath, '//nav[contains(@class,"hui-modnav")]/a[@aria-current="page"]');
        self::assertStringContainsString('Overview', $current->textContent);

        $document = json_decode($this->text($xpath, '//script[@data-role="' . self::ISLAND . '-config"]'), true);
        self::assertIsArray($document);
        $page = $this->at($document, 'page');
        self::assertIsArray($page);
        self::assertIsString($this->at($page, 'urls', 'choices'));
        self::assertIsString($this->at($page, 'urls', 'status'));
        self::assertNotSame('', $this->at($page, 'timezone'));
        self::assertNotSame('', $this->at($page, 'formKey'));
        self::assertIsString($this->at($page, 'phrases', 'overview.choices.title'));
        $stores = $this->at($page, 'data', 'stores');
        self::assertIsArray($stores);
        self::assertContains($this->storeViewId(), array_column($stores, 'id'));
        self::assertSame(7, $this->at($page, 'data', 'choices', 'days'));
        self::assertSame(6, $this->at($page, 'data', 'choices', 'split', 'acceptAll'));
        self::assertIsBool($this->at($page, 'data', 'status', 'setUp'));
        self::assertIsArray($this->at($page, 'data', 'attention'));
        self::assertIsString($this->at($page, 'data', 'links', 'setup'));
        self::assertStringContainsString('Hryvinskyi_CookieConsent/js/admin-pages/overview', $html);
    }

    public function testTheNavigationShowsOnlyTheTabsTheAdminMayOpen(): void
    {
        $this->allowOnly(['Hryvinskyi_CookieConsent::overview']);

        $this->follow(self::PAGE);

        $xpath = $this->parse((string) $this->httpResponse()->getBody());
        $tabs = $xpath->query('//nav[contains(@class,"hui-modnav")]/a');
        self::assertInstanceOf(\DOMNodeList::class, $tabs);
        $labels = [];
        foreach ($tabs as $tab) {
            self::assertInstanceOf(\DOMElement::class, $tab);
            $labels[] = trim((string) preg_replace('/\s+/', ' ', $tab->textContent));
        }
        self::assertSame(['Overview'], $labels);
        $page = json_decode($this->text($xpath, '//script[@data-role="' . self::ISLAND . '-config"]'), true);
        self::assertNull(
            $this->at($page, 'page', 'data', 'links', 'setup'),
            'no link to a page the admin may not open'
        );
    }

    public function testTheNavigationListsEveryTabInTheDesignsOrderToAnAdminWhoMayOpenThemAll(): void
    {
        $this->follow(self::PAGE);

        $xpath = $this->parse((string) $this->httpResponse()->getBody());
        $tabs = $xpath->query('//nav[contains(@class,"hui-modnav")]/a');
        self::assertInstanceOf(\DOMNodeList::class, $tabs);
        $labels = [];
        foreach ($tabs as $tab) {
            self::assertInstanceOf(\DOMElement::class, $tab);
            $labels[] = trim((string) preg_replace('/\s+/', ' ', $tab->textContent));
        }
        self::assertSame(
            ['Overview', 'Setup', 'Declaration', 'Observed', 'Blocking rules', 'Records', 'Advanced settings'],
            $labels
        );
    }

    public function testAWriteWithoutTheFormKeyIsRefusedBeforeItsActionRuns(): void
    {
        self::assertSame('hryvinskyi_cookieconsent/check/latest', CheckLatest::ROUTE);

        $this->assertPostWithoutFormKeyIsRefused('backend/cookieconsent/check/latest', ['store_id' => 1]);
    }

    /**
     * @param array<string, int> $decisions decisions by method, counted today
     */
    private function seedToday(array $decisions): void
    {
        $tables = Bootstrap::getObjectManager()->get(StatisticsTables::class);
        self::assertInstanceOf(StatisticsTables::class, $tables);
        foreach ($decisions as $method => $count) {
            $tables->insertStat(StatTables::DECISION_TABLE, gmdate('Y-m-d'), $this->storeViewId(), $method, $count);
        }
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
