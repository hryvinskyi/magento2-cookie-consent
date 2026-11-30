<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml\Declaration;

use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsAnAdminPage;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The Declaration page, rendered by the real admin: the header and the module navigation above the island root, and
 * the island's document with the default texts' categories, the revision, the store views, the limits and every
 * endpoint the island calls
 *
 * The parent class adds the access tests for the Declaration's own resource. The island's built file is not run here.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class DeclarationIndexTest extends AbstractBackendController
{
    use AsksAsAnAdminPage;

    private const PAGE = 'backend/cookieconsent/declaration/index';
    private const ISLAND = 'cookie-consent-declaration';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::declaration';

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
        $this->follow(self::PAGE);

        $html = (string) $this->httpResponse()->getBody();
        self::assertSame(200, $this->httpResponse()->getHttpResponseCode());
        $xpath = $this->parse($html);
        self::assertSame(
            'Declaration',
            trim($this->text($xpath, '//header[@class="cookie-consent-admin__header"]//h1'))
        );
        $root = $this->element($xpath, '//div[@data-role="' . self::ISLAND . '"]');
        self::assertNotSame('', $root->getAttribute('data-failed-text'));
        $current = $this->element($xpath, '//nav[contains(@class,"hui-modnav")]/a[@aria-current="page"]');
        self::assertStringContainsString('Declaration', $current->textContent);

        $document = json_decode($this->text($xpath, '//script[@data-role="' . self::ISLAND . '-config"]'), true);
        self::assertIsArray($document);
        $page = $this->at($document, 'page');
        self::assertIsArray($page);
        $endpoints = [
            'categories', 'add', 'texts', 'offered', 'reorder', 'delete', 'raise',
            'trackers', 'saveTracker', 'removeTracker', 'suggest',
        ];
        foreach ($endpoints as $endpoint) {
            self::assertIsString($this->at($page, 'urls', $endpoint), $endpoint);
        }
        self::assertIsString($this->at($page, 'phrases', 'declaration.categories.add'));
        self::assertIsString($this->at($page, 'phrases', 'declaration.refused.in_use'));
        self::assertIsString($this->at($page, 'phrases', 'declaration.trackers.add'));
        self::assertIsString($this->at($page, 'phrases', 'declaration.trackers.refused.pattern_taken'));
        $codes = array_column((array) $this->at($page, 'data', 'categories'), 'code');
        self::assertContains('necessary', $codes);
        self::assertSame('necessary', $codes[0] ?? null, 'the essential category comes first');
        self::assertIsInt($this->at($page, 'data', 'revision', 'current'));
        self::assertContains(
            $this->storeViewId(),
            array_column((array) $this->at($page, 'data', 'stores'), 'id')
        );
        self::assertIsInt($this->at($page, 'data', 'trackers'));
        self::assertSame(200, $this->at($page, 'data', 'limits', 'descriptionHint'));
        self::assertIsArray($this->at($page, 'data', 'storefront'));
        self::assertIsBool($this->at($page, 'data', 'textHelp', 'present'));
        self::assertStringContainsString('Hryvinskyi_CookieConsent/js/admin-pages/declaration', $html);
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
