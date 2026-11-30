<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin;

use Hryvinskyi\CookieConsent\ViewModel\Admin\AdminPage;
use Hryvinskyi\CookieConsent\ViewModel\Admin\PageContentInterface;
use Hryvinskyi\CookieConsent\ViewModel\Admin\PagePhrasesInterface;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use PHPUnit\Framework\TestCase;

/**
 * A consent admin page's island: its name and entry as the page declares them, and its document's page part
 */
class AdminPageTest extends TestCase
{
    public function testHandsTheHostThePagesNameEntryAndLines(): void
    {
        $page = $this->page(['k' => 'Text'], ['choices' => 'https://admin.test/c/'], ['n' => 1]);

        self::assertSame('cookie-consent-overview', $page->getName());
        self::assertSame('Hryvinskyi_CookieConsent::js/admin-pages/overview.js', $page->getEntry());
        self::assertSame('cookie-consent-page', $page->getRootClass());
        self::assertSame([], $page->getImports(), 'the kit and the UI library come from the host\'s own map');
        self::assertSame([], $page->getStyles(), 'the pages\' stylesheet is linked by their layout handle');
        self::assertSame('Loading…', $page->getLoadingText());
        self::assertSame('It failed.', $page->getFailedText());
    }

    public function testTheDocumentCarriesThePhrasesTheEndpointsTheTimeZoneTheFormKeyAndTheData(): void
    {
        $page = $this->page(['k' => 'Text'], ['choices' => 'https://admin.test/c/'], ['n' => 1]);

        self::assertSame([
            'phrases' => ['k' => 'Text'],
            'urls' => ['choices' => 'https://admin.test/c/'],
            'timezone' => 'Europe/Berlin',
            'formKey' => 'form-key',
            'data' => ['n' => 1],
        ], $page->getConfig());
    }

    public function testEmptyPartsArePrintedAsJsonObjects(): void
    {
        $config = $this->page([], [], [])->getConfig();

        self::assertSame(
            '{"phrases":{},"urls":{},"timezone":"Europe/Berlin","formKey":"form-key","data":{}}',
            json_encode($config, JSON_UNESCAPED_SLASHES)
        );
    }

    /**
     * @param array<string, string> $phrases
     * @param array<string, string> $urls
     * @param array<string, int> $data
     */
    private function page(array $phrases, array $urls, array $data): AdminPage
    {
        $wording = $this->createMock(PagePhrasesInterface::class);
        $wording->method('getPhrases')->willReturn($phrases);
        $content = $this->createMock(PageContentInterface::class);
        $content->method('getUrls')->willReturn($urls);
        $content->method('getData')->willReturn($data);
        $content->method('getLoadingText')->willReturn('Loading…');
        $content->method('getFailedText')->willReturn('It failed.');
        $timezone = $this->createMock(TimezoneInterface::class);
        $timezone->method('getConfigTimezone')->willReturn('Europe/Berlin');
        $formKey = $this->createMock(FormKey::class);
        $formKey->method('getFormKey')->willReturn('form-key');

        return new AdminPage(
            $wording,
            $content,
            $timezone,
            $formKey,
            'cookie-consent-overview',
            'Hryvinskyi_CookieConsent::js/admin-pages/overview.js'
        );
    }
}
