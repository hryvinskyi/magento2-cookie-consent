<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Records;

use Hryvinskyi\CookieConsent\Model\Admin\Records\RecordsPermissions;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Hryvinskyi\CookieConsent\Test\Integration\Model\Record\Fixture\SeededRecords;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The Records page through the real admin: the header, the navigation with Records current, and the island with its
 * document — the nine endpoints, the wording, the first page of the newest records without the test ones, the notice,
 * what the admin may do, the link to the setup wizard only for an admin who may open it
 *
 * The parent class adds the access tests for the page's resource.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class RecordsIndexTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const PAGE = 'backend/cookieconsent/records/index';
    private const ISLAND = 'cookie-consent-records';
    private const ENDPOINTS = [
        'search',
        'find',
        'detail',
        'pdf',
        'delete',
        'exportStart',
        'exportStatus',
        'exportCancel',
        'exportDownload',
    ];

    /**
     * @var string
     */
    protected $resource = RecordsPermissions::READ_RESOURCE;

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
        $seeded = new SeededRecords();
        $shown = $seeded->write(recordedAt: time() - 10);
        $test = $seeded->write(recordedAt: time() - 5, test: true);

        $this->follow(self::PAGE);

        $html = (string) $this->httpResponse()->getBody();
        self::assertSame(200, $this->httpResponse()->getHttpResponseCode());
        $xpath = $this->parse($html);
        self::assertSame('Records', trim($this->text($xpath, '//header[@class="cookie-consent-admin__header"]//h1')));
        $current = $this->element($xpath, '//nav[contains(@class,"hui-modnav")]/a[@aria-current="page"]');
        self::assertStringContainsString('Records', $current->textContent);
        $root = $this->element($xpath, '//div[@data-role="' . self::ISLAND . '"]');
        self::assertNotSame('', $root->getAttribute('data-failed-text'));

        $page = $this->at($this->document($xpath), 'page');
        self::assertIsArray($page);
        foreach (self::ENDPOINTS as $name) {
            self::assertIsString($this->at($page, 'urls', $name), $name);
        }
        self::assertIsString($this->at($page, 'phrases', 'records.find.label'));
        self::assertSame(12, $this->at($page, 'data', 'pageSize'));
        $ids = array_column((array) $this->at($page, 'data', 'page', 'records'), 'consentId');
        self::assertContains($shown, $ids);
        self::assertNotContains($test, $ids, 'test-mode records are left out as the page opens');
        self::assertIsInt($this->at($page, 'data', 'notice', 'retentionDays'));
        self::assertSame(['export' => true, 'delete' => true], $this->at($page, 'data', 'permissions'));
        self::assertIsString($this->at($page, 'data', 'links', 'rules'));
        self::assertStringContainsString('Hryvinskyi_CookieConsent/js/admin-pages/records', $html);
    }

    public function testAnAdminWhoMayOnlyReadIsOfferedNeitherExportNorDeletionNorTheWizard(): void
    {
        $this->allowOnly([RecordsPermissions::READ_RESOURCE]);
        $this->denyRules([RecordsPermissions::EXPORT_RESOURCE, RecordsPermissions::DELETE_RESOURCE]);

        $this->follow(self::PAGE);

        $page = $this->at($this->document($this->parse((string) $this->httpResponse()->getBody())), 'page');
        self::assertSame(['export' => false, 'delete' => false], $this->at($page, 'data', 'permissions'));
        self::assertNull($this->at($page, 'data', 'export'));
        self::assertNull($this->at($page, 'data', 'links', 'rules'));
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
