<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin;

use Hryvinskyi\CookieConsent\Test\Unit\Fake\PolicyRevisionFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake\BannerTemplatesFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake\DefaultBannerTextsFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake\EscaperFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake\InheritedValuesFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake\ModuleScriptFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake\PreviewAssetsFake;
use Hryvinskyi\CookieConsent\ViewModel\Admin\BannerPreview;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use PHPUnit\Framework\TestCase;

/**
 * The preview's template, rendered as the platform's template engine renders it, with the view model built on
 * fakes: the bar's three groups with their first option pressed, the stage, the page config inside the preview's
 * element, the field logic started on that element, the stylesheet and the entry module; without the view model,
 * nothing
 */
class BannerPreviewTemplateTest extends TestCase
{
    private const MARKUP = '<template id="hryvinskyi-cookie-consent-banner"><p>Change</p></template></script>';

    public function testTheBarHoldsThreeGroupsOfTwoWithTheFirstPressed(): void
    {
        $xpath = $this->rendered();

        $groups = [];
        foreach ($this->elements($xpath, '//*[@data-hcc-preview-group]') as $group) {
            $values = [];
            foreach ($this->elements($xpath, './/button', $group) as $button) {
                self::assertSame('button', $button->getAttribute('type'));
                $values[$button->getAttribute('data-hcc-preview-value')] = $button->getAttribute('aria-pressed');
            }
            self::assertSame('group', $group->getAttribute('role'));
            self::assertNotSame('', $group->getAttribute('aria-label'));
            $groups[$group->getAttribute('data-hcc-preview-group')] = $values;
        }

        self::assertSame([
            'view' => ['banner' => 'true', 'after' => 'false'],
            'device' => ['desktop' => 'true', 'phone' => 'false'],
            'shop' => ['light' => 'true', 'dark' => 'false'],
        ], $groups);
    }

    public function testThePageConfigSitsInThePreviewsElementBesideTheStage(): void
    {
        $xpath = $this->rendered();

        $root = $this->single($xpath, '//*[@id="' . BannerPreview::ROOT_ID . '"]');
        $this->single($xpath, './/*[@data-hcc-preview-stage]', $root);
        $script = $this->single(
            $xpath,
            './script[@type="application/json"][@data-role="hryvinskyi-cookie-consent-preview-config"]',
            $root
        );
        $config = json_decode($script->textContent, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($config);
        self::assertSame(self::MARKUP, $config['templates'] ?? null);
        self::assertSame([], $this->elements($xpath, '//template'), 'The templates stay inside the JSON.');
    }

    public function testTheFieldLogicIsStartedOnThePreviewTheStylesheetLinkedAndTheEntryLoaded(): void
    {
        $xpath = $this->rendered();

        $init = $this->single($xpath, '//script[@type="text/x-magento-init"]');
        $declared = json_decode($init->textContent, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($declared);
        self::assertSame(['#' . BannerPreview::ROOT_ID], array_keys($declared));
        $link = $this->single($xpath, '//link[@rel="stylesheet"]');
        self::assertSame(
            'https://admin.example/static/Hryvinskyi_CookieConsent/css/banner-preview.css?a=1&b=<2>',
            $link->getAttribute('href')
        );
        $this->single($xpath, '//script[@type="module"][@data-entry="' . BannerPreview::ENTRY . '"]');
    }

    public function testNothingIsPrintedWithoutTheViewModel(): void
    {
        self::assertSame('', trim($this->render(new DataObject())));
    }

    /**
     * The template's markup as a document to query
     *
     * @return \DOMXPath
     */
    private function rendered(): \DOMXPath
    {
        $document = new \DOMDocument();
        $html = $this->render(new DataObject(['preview' => $this->viewModel()]));
        self::assertTrue($document->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>',
            LIBXML_NOERROR
        ));

        return new \DOMXPath($document);
    }

    /**
     * Renders the template with the block it is handed, as the platform's template engine does
     *
     * @param DataObject $block
     * @return string
     */
    private function render(DataObject $block): string
    {
        $file = dirname(__DIR__, 4) . '/view/adminhtml/templates/system/config/banner-preview.phtml';
        $render = static function (string $file, DataObject $block): string {
            ob_start();
            try {
                include $file;
            } finally {
                $output = ob_get_clean();
            }

            return is_string($output) ? $output : '';
        };

        return $render($file, $block);
    }

    /**
     * @return BannerPreview
     */
    private function viewModel(): BannerPreview
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturn(null);

        return new BannerPreview(
            $request,
            new BannerTemplatesFake(self::MARKUP),
            new DefaultBannerTextsFake(),
            new PreviewAssetsFake(),
            new InheritedValuesFake(),
            new PolicyRevisionFake(4),
            new ModuleScriptFake(),
            new JsonHexTag(),
            new EscaperFake()
        );
    }

    /**
     * @param \DOMXPath $xpath
     * @param string $query
     * @param \DOMNode|null $context
     * @return list<\DOMElement>
     */
    private function elements(\DOMXPath $xpath, string $query, ?\DOMNode $context = null): array
    {
        $found = $xpath->query($query, $context);
        self::assertInstanceOf(\DOMNodeList::class, $found);
        $elements = [];
        foreach ($found as $node) {
            self::assertInstanceOf(\DOMElement::class, $node);
            $elements[] = $node;
        }

        return $elements;
    }

    /**
     * @param \DOMXPath $xpath
     * @param string $query
     * @param \DOMNode|null $context
     * @return \DOMElement
     */
    private function single(\DOMXPath $xpath, string $query, ?\DOMNode $context = null): \DOMElement
    {
        $found = $this->elements($xpath, $query, $context);
        self::assertCount(1, $found, $query);
        $element = $found[0] ?? null;
        self::assertInstanceOf(\DOMElement::class, $element);

        return $element;
    }
}
