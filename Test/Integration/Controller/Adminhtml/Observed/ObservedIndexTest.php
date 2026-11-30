<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Observed;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Admin\Observed\ObservedPermissions;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Observation\Fixture\ObservationTableRows;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The Observed page through the real admin: the shared header and navigation with the tab current and the waiting
 * names counted beside it, and the island with its document — the endpoints, the wording, the first page of the
 * waiting names, the collection, what the admin may do and the pages it may open. An admin who may read the page but
 * neither switch collection on, nor raise the revision, nor open the Declaration or the settings is offered none of
 * them. The parent class adds the access tests for the page's resource.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class ObservedIndexTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const PAGE = 'backend/cookieconsent/observed/index';
    private const ISLAND = 'cookie-consent-observed';
    private const NAME = ObservationTableRows::PREFIX . 'ccobsidx_waiting';
    private const ENDPOINTS = [
        'list',
        'declare',
        'declareMany',
        'ignore',
        'restore',
        'undo',
        'review',
        'startCollecting',
        'suggest',
        'raise',
    ];

    /**
     * @var string
     */
    protected $resource = ObservedPermissions::READ_RESOURCE;

    /**
     * @var string
     */
    protected $uri = self::PAGE;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_GET;

    public function testThePagePrintsTheHeaderTheCountedTabAndTheIslandWithItsFirstState(): void
    {
        $rows = $this->testObjectManager()->get(ObservationTableRows::class);
        self::assertInstanceOf(ObservationTableRows::class, $rows);
        $id = $rows->insert(StorageKind::Cookie, self::NAME, ['initiator' => 'static.ccobsidx.example']);
        $waiting = $rows->waiting();

        $this->follow(self::PAGE);

        $html = (string) $this->httpResponse()->getBody();
        self::assertSame(200, $this->httpResponse()->getHttpResponseCode());
        $xpath = $this->parse($html);
        self::assertSame('Observed', trim($this->text($xpath, '//header[@class="cookie-consent-admin__header"]//h1')));
        $current = $this->element($xpath, '//nav[contains(@class,"hui-modnav")]/a[@aria-current="page"]');
        self::assertStringContainsString('Observed', $current->textContent);
        self::assertStringContainsString((string) $waiting, $current->textContent, 'the waiting names counted');
        $root = $this->element($xpath, '//div[@data-role="' . self::ISLAND . '"]');
        self::assertNotSame('', $root->getAttribute('data-failed-text'));

        $page = $this->at($this->document($xpath), 'page');
        self::assertIsArray($page);
        foreach (self::ENDPOINTS as $name) {
            self::assertIsString($this->at($page, 'urls', $name), $name);
        }
        self::assertIsString($this->at($page, 'phrases', 'observed.tab.waiting'));
        self::assertSame('waiting', $this->at($page, 'data', 'tab'));
        self::assertFalse($this->at($page, 'data', 'flagged'));
        self::assertSame(50, $this->at($page, 'data', 'pageSize'));
        $listed = array_column((array) $this->at($page, 'data', 'listing', 'rows'), null, 'id');
        self::assertSame(self::NAME, $this->at($listed, $id, 'name'));
        self::assertSame('static.ccobsidx.example', $this->at($listed, $id, 'host'));
        self::assertSame($waiting, $this->at($page, 'data', 'counts', 'waiting'));
        self::assertIsBool($this->at($page, 'data', 'collection', 'on'));
        self::assertIsInt($this->at($page, 'data', 'collection', 'keepDays'));
        self::assertIsArray($this->at($page, 'data', 'categories'));
        self::assertIsBool($this->at($page, 'data', 'textHelp', 'present'));
        self::assertSame(['startCollecting' => true, 'raise' => true], $this->at($page, 'data', 'permissions'));
        self::assertIsString($this->at($page, 'data', 'links', 'settings'));
        self::assertIsString($this->at($page, 'data', 'links', 'declaration'));
        self::assertIsInt($this->at($page, 'data', 'revision'));
        self::assertStringContainsString('Hryvinskyi_CookieConsent/js/admin-pages/observed', $html);
    }

    public function testTheAddressOpensTheFilterOfTheNamesSetWithoutConsent(): void
    {
        $this->httpRequest()->setQueryValue('flagged', '1');

        $this->follow(self::PAGE);

        $page = $this->at($this->document($this->parse((string) $this->httpResponse()->getBody())), 'page');
        self::assertTrue($this->at($page, 'data', 'flagged'));
    }

    public function testAnAdminWhoMayOnlyReadIsOfferedNoActOfTheOtherResourcesAndNoLink(): void
    {
        $this->allowOnly([ObservedPermissions::READ_RESOURCE]);
        $this->denyRules([ObservedPermissions::SETTINGS_RESOURCE]);

        $this->follow(self::PAGE);

        $page = $this->at($this->document($this->parse((string) $this->httpResponse()->getBody())), 'page');
        self::assertSame(['startCollecting' => false, 'raise' => false], $this->at($page, 'data', 'permissions'));
        self::assertNull($this->at($page, 'data', 'links', 'settings'));
        self::assertNull($this->at($page, 'data', 'links', 'declaration'));
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $rows = $this->testObjectManager()->get(ObservationTableRows::class);
        if ($rows instanceof ObservationTableRows) {
            $rows->removeTestRows();
        }
        parent::tearDown();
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
