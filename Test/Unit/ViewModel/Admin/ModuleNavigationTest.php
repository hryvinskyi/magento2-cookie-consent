<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin;

use Hryvinskyi\CookieConsent\Model\Admin\Page\KeyedAdminUrlInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake\AuthorizationFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake\CountFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake\EscaperFake;
use Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake\StoreViewsFake;
use Hryvinskyi\CookieConsent\ViewModel\Admin\ModuleNavigation;
use Magento\Backend\Block\Template;
use Magento\Framework\Escaper;
use PHPUnit\Framework\TestCase;

/**
 * The consent admin's tabs: only those the admin may open, in sort order, the page shown now marked, a waiting count
 * beside a label, and the header that prints them escaped
 */
class ModuleNavigationTest extends TestCase
{
    private const TEMPLATE = __DIR__ . '/../../../../view/adminhtml/templates/admin/header.phtml';
    private const HOSTILE = '"><script>alert(1)</script> & \'quoted\'';

    /**
     * @var array<string, array<string, mixed>>
     */
    private const ITEMS = [
        'records' => [
            'label' => 'Records',
            'route' => 'hryvinskyi_cookieconsent/records/index',
            'resource' => 'Hryvinskyi_CookieConsent::records',
            'sortOrder' => 50,
        ],
        'overview' => [
            'label' => 'Overview',
            'route' => 'hryvinskyi_cookieconsent/overview/index',
            'resource' => 'Hryvinskyi_CookieConsent::overview',
            'sortOrder' => 10,
        ],
        'setup' => [
            'label' => 'Setup',
            'route' => 'hryvinskyi_setup_wizard/wizard/index',
            'params' => ['id' => 'cookie_consent'],
            'resource' => 'Hryvinskyi_CookieConsent::setup',
            'sortOrder' => 20,
        ],
    ];

    public function testShowsOnlyTheTabsTheAdminMayOpenInSortOrderWithTheCurrentOneMarked(): void
    {
        $navigation = $this->navigation(
            self::ITEMS,
            ['Hryvinskyi_CookieConsent::overview', 'Hryvinskyi_CookieConsent::setup']
        );

        $links = $navigation->getLinks('overview');

        self::assertSame(['overview', 'setup'], array_column($links, 'code'));
        self::assertSame([true, false], array_column($links, 'current'));
        self::assertSame(
            'https://admin.test/admin/hryvinskyi_setup_wizard/wizard/index/id/cookie_consent/key/0a1b2c/',
            $links[1]['url'],
            'the address is the admin URL builder\'s, with its parameters and secret key'
        );
        self::assertSame('Overview', $navigation->getPageName('overview'));
        self::assertSame('', $navigation->getPageName('unknown'));
    }

    public function testShowsATabsCountAndLeavesOutACountThatFails(): void
    {
        $logger = new LoggerFake();
        $items = self::ITEMS;
        $items['overview']['count'] = new CountFake(7);
        $items['setup']['count'] = new CountFake(3, true);
        $navigation = $this->navigation(
            $items,
            ['Hryvinskyi_CookieConsent::overview', 'Hryvinskyi_CookieConsent::setup'],
            $logger
        );

        self::assertSame([7, 0], array_column($navigation->getLinks('setup'), 'count'));
        self::assertCount(1, $logger->records);
        self::assertSame('setup', $logger->records[0]['context']['tab'] ?? null);
    }

    public function testRefusesATabDeclaredWrongly(): void
    {
        $items = self::ITEMS;
        $items['setup']['route'] = 'cookieconsent/overview';
        $navigation = $this->navigation($items, ['Hryvinskyi_CookieConsent::setup']);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"setup"');

        $navigation->getLinks('overview');
    }

    public function testTheHeaderPrintsTheModuleThePageTheStorefrontAndThePermittedTabs(): void
    {
        $items = self::ITEMS;
        $items['overview']['count'] = new CountFake(7);
        $navigation = $this->navigation(
            $items,
            ['Hryvinskyi_CookieConsent::overview', 'Hryvinskyi_CookieConsent::setup'],
            null,
            'https://shop.test/'
        );

        $xpath = $this->parse($this->render($navigation, 'overview'));

        self::assertSame('Overview', $this->text($xpath, '//h1'));
        self::assertSame('https://shop.test/', $this->attribute($xpath, '//a[@target="_blank"]', 'href'));
        $tabs = $xpath->query('//nav[@class="hui-modnav cookie-consent-admin__nav"]/a');
        self::assertInstanceOf(\DOMNodeList::class, $tabs);
        self::assertSame(2, $tabs->length, 'records is not shown to an admin without its resource');
        self::assertSame('Overview7', $this->text($xpath, '//nav/a[@aria-current="page"]'));
        self::assertSame('7', $this->text($xpath, '//nav/a[@aria-current="page"]/span[@class="hui-modnav__count"]'));
        self::assertSame('Setup', $this->text($xpath, '//nav/a[not(@aria-current)]'));
    }

    public function testTheHeaderPrintsEverythingAsText(): void
    {
        $items = self::ITEMS;
        $items['overview']['label'] = self::HOSTILE;
        $navigation = $this->navigation($items, ['Hryvinskyi_CookieConsent::overview'], null, self::HOSTILE);

        $html = $this->render($navigation, 'overview');

        self::assertStringNotContainsString('<script>alert', $html);
        $xpath = $this->parse($html);
        self::assertSame(self::HOSTILE, $this->text($xpath, '//h1'));
        self::assertSame(self::HOSTILE, $this->text($xpath, '//nav/a'));
        self::assertSame(self::HOSTILE, $this->attribute($xpath, '//a[@target="_blank"]', 'href'));
    }

    public function testTheHeaderLeavesOutTheStorefrontLinkWithoutAStoreView(): void
    {
        $xpath = $this->parse($this->render($this->navigation(self::ITEMS, []), 'overview'));

        $links = $xpath->query('//a[@target="_blank"]');
        self::assertInstanceOf(\DOMNodeList::class, $links);
        self::assertSame(0, $links->length);
    }

    public function testTheHeaderNeedsTheNavigation(): void
    {
        $block = $this->createMock(Template::class);
        $block->method('getData')->willReturn(null);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('needs the module navigation view model');

        $this->include($block, new EscaperFake());
    }

    /**
     * @param array<string, array<string, mixed>> $items
     * @param list<string> $allowed
     * @param LoggerFake|null $logger
     * @param string $home
     * @return ModuleNavigation
     */
    private function navigation(
        array $items,
        array $allowed,
        ?LoggerFake $logger = null,
        string $home = ''
    ): ModuleNavigation {
        $urls = $this->createMock(KeyedAdminUrlInterface::class);
        $urls->method('getUrl')->willReturnCallback(
            static function (?string $route = null, ?array $params = null): string {
                $path = (string) $route;
                foreach ($params ?? [] as $name => $value) {
                    $path .= '/' . $name . '/' . (is_scalar($value) ? (string) $value : '');
                }

                return 'https://admin.test/admin/' . $path . '/key/0a1b2c/';
            }
        );

        return new ModuleNavigation(
            new AuthorizationFake($allowed),
            $urls,
            new StoreViewsFake([], $home),
            $logger ?? new LoggerFake(),
            $items
        );
    }

    private function render(ModuleNavigation $navigation, string $current): string
    {
        $block = $this->createMock(Template::class);
        $block->method('getData')->willReturnCallback(
            static fn (string $key = ''): mixed => match ($key) {
                'view_model' => $navigation,
                'current' => $current,
                default => null,
            }
        );

        return $this->include($block, new EscaperFake());
    }

    private function include(Template $block, Escaper $escaper): string
    {
        ob_start();
        try {
            (static function (string $template) use ($block, $escaper): void {
                include $template;
            })(self::TEMPLATE);
        } finally {
            $html = ob_get_clean();
        }

        return is_string($html) ? $html : '';
    }

    private function parse(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        $errors = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>'
        );
        libxml_clear_errors();
        libxml_use_internal_errors($errors);

        return new \DOMXPath($document);
    }

    private function text(\DOMXPath $xpath, string $query): string
    {
        $nodes = $xpath->query($query);
        self::assertInstanceOf(\DOMNodeList::class, $nodes);
        $node = $nodes->item(0);
        self::assertInstanceOf(\DOMNode::class, $node, $query);

        return trim($node->textContent);
    }

    private function attribute(\DOMXPath $xpath, string $query, string $name): string
    {
        $nodes = $xpath->query($query);
        self::assertInstanceOf(\DOMNodeList::class, $nodes);
        $node = $nodes->item(0);
        self::assertInstanceOf(\DOMElement::class, $node, $query);

        return $node->getAttribute($name);
    }
}
