<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Controller\Adminhtml;

use Hryvinskyi\CookieConsent\Model\Banner\Preview\PreviewAssetsInterface;
use Hryvinskyi\CookieConsent\Test\Integration\Fixture\AsksAsTheWizard;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\View\Asset\File;
use Magento\Framework\View\Asset\Repository;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * The consent wizard's page, rendered by the real admin, carries what its banner preview is drawn from: the preview
 * host under the specifier the page's import map resolves to the host's file, the storefront's banner module, trigger
 * module and stylesheet at the addresses the admin area serves them under, each a file the deployment holds, and the
 * templates and empty texts in the admin user's language
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class ConsentWizardPreviewTest extends AbstractBackendController
{
    use AsksAsTheWizard;

    private const PAGE = 'backend/hryvinskyi_setup_wizard/wizard/index/id/cookie_consent';

    /**
     * @var string
     */
    protected $resource = 'Hryvinskyi_CookieConsent::setup';

    /**
     * @var string
     */
    protected $uri = self::PAGE;

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_GET;

    public function testPageCarriesThePreviewAndItsFilesResolve(): void
    {
        $xpath = $this->page();
        $config = $this->config($xpath);
        $extensions = $config['extensions'] ?? null;
        self::assertIsArray($extensions);
        $data = $extensions['cookie_consent'] ?? null;
        self::assertIsArray($data);
        $preview = $data['preview'] ?? null;
        self::assertIsArray($preview);

        $assets = Bootstrap::getObjectManager()->get(Repository::class);
        self::assertInstanceOf(Repository::class, $assets);
        $host = $preview['host'] ?? null;
        self::assertIsString($host);
        self::assertSame($assets->getUrl(PreviewAssetsInterface::HOST), $this->imports($xpath)[$host] ?? null);
        foreach ([
            'banner' => PreviewAssetsInterface::BANNER,
            'trigger' => PreviewAssetsInterface::TRIGGER,
            'styles' => PreviewAssetsInterface::STYLES,
        ] as $key => $fileId) {
            self::assertSame($assets->getUrl($fileId), $preview[$key] ?? null, $key);
        }
        foreach ([
            PreviewAssetsInterface::HOST,
            PreviewAssetsInterface::BANNER,
            PreviewAssetsInterface::TRIGGER,
            PreviewAssetsInterface::STYLES,
        ] as $fileId) {
            $asset = $assets->createAsset($fileId);
            self::assertInstanceOf(File::class, $asset);
            self::assertFileExists($asset->getSourceFile(), $fileId);
        }

        $fallback = $preview['fallback'] ?? null;
        self::assertIsArray($fallback);
        self::assertIsString($fallback['templates'] ?? null);
        self::assertStringContainsString('id="hryvinskyi-cookie-consent-banner"', $fallback['templates']);
        self::assertStringContainsString('id="hryvinskyi-cookie-consent-trigger"', $fallback['templates']);
        self::assertIsArray($fallback['texts'] ?? null);
        self::assertSame('We use cookies', $fallback['texts']['textTitle'] ?? null);
        self::assertIsArray($preview['languages'] ?? null);
    }

    /**
     * The page as the admin renders it
     *
     * @return \DOMXPath
     */
    private function page(): \DOMXPath
    {
        $this->follow(self::PAGE);
        $response = $this->httpResponse();
        self::assertSame(200, $response->getHttpResponseCode(), (string) $response->getBody());
        $document = new \DOMDocument();
        $errors = libxml_use_internal_errors(true);
        $document->loadHTML((string) $response->getBody());
        libxml_clear_errors();
        libxml_use_internal_errors($errors);

        return new \DOMXPath($document);
    }

    /**
     * The page configuration the page printed: the page part of the island's document
     *
     * @param \DOMXPath $xpath
     * @return array<mixed>
     */
    private function config(\DOMXPath $xpath): array
    {
        $scripts = $this->elements(
            $xpath,
            '//div[@data-role="admin-setup-wizard"]/script[@type="application/json"]'
            . '[@data-role="admin-setup-wizard-config"]'
        );
        self::assertCount(1, $scripts);
        $decoded = json_decode($scripts[0]->textContent, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        self::assertIsArray($decoded['page'] ?? null);

        return $decoded['page'];
    }

    /**
     * The import map the page printed
     *
     * @param \DOMXPath $xpath
     * @return array<string, string>
     */
    private function imports(\DOMXPath $xpath): array
    {
        $maps = $this->elements($xpath, '//script[@type="importmap"]');
        self::assertCount(1, $maps);
        $map = json_decode($maps[0]->textContent, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($map);
        self::assertIsArray($map['imports'] ?? null);
        $imports = [];
        foreach ($map['imports'] as $specifier => $address) {
            self::assertIsString($address);
            $imports[(string) $specifier] = $address;
        }

        return $imports;
    }

    /**
     * The elements an XPath expression selects
     *
     * @param \DOMXPath $xpath
     * @param string $expression
     * @return list<\DOMElement>
     */
    private function elements(\DOMXPath $xpath, string $expression): array
    {
        $found = [];
        $nodes = $xpath->query($expression);
        foreach ($nodes === false ? [] : $nodes as $node) {
            if ($node instanceof \DOMElement) {
                $found[] = $node;
            }
        }

        return $found;
    }
}
