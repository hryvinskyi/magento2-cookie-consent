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
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use PHPUnit\Framework\TestCase;

/**
 * The configuration page's banner preview prints a page config with the preview's addresses, the templates and
 * default texts of the page's scope, every followed field's element id and inherited value, and the warning of each
 * own colour pair that reads poorly, all escaped for a script element; a field logic config with the current revision
 * and each look's own corners; and its entry module through the admin's module script port
 */
class BannerPreviewTest extends TestCase
{
    private const ID = 'hryvinskyi_cookie_consent_';

    public function testThePageConfigHoldsEveryKeyTheModuleReads(): void
    {
        $config = $this->decoded($this->parts([])['viewModel']->pageConfig());

        self::assertSame(
            [
                'host', 'banner', 'trigger', 'styles', 'templates', 'defaults', 'fields', 'inherited', 'failureText',
                'paletteWarnings',
            ],
            array_keys($config)
        );
        self::assertSame(
            'https://admin.example/static/Hryvinskyi_CookieConsent/js/preview/banner-preview.js?a=1&b=<2>',
            $config['host']
        );
        self::assertSame(
            'https://admin.example/static/Hryvinskyi_CookieConsent/js/ui/banner.js?a=1&b=<2>',
            $config['banner']
        );
        self::assertSame(
            'https://admin.example/static/Hryvinskyi_CookieConsent/js/ui/trigger.js?a=1&b=<2>',
            $config['trigger']
        );
        self::assertSame(
            'https://admin.example/static/Hryvinskyi_CookieConsent/css/cookie-consent.css?a=1&b=<2>',
            $config['styles']
        );
        self::assertSame('The preview could not be drawn. The settings below work as usual.', $config['failureText']);
    }

    public function testThePageConfigHoldsTheWarningOfEachPairWithItsRatioAndColourLeftToThePage(): void
    {
        $config = $this->decoded($this->parts([])['viewModel']->pageConfig());

        self::assertSame([
            'text' => 'Text on this background is hard to read (%1:1, needs 4.5:1). The banner shows it in %2.',
            'buttons' => 'Button text on the buttons is hard to read (%1:1, needs 4.5:1). The buttons show it in %2.',
            'primary' => 'Button text on the main button is hard to read (%1:1, needs 4.5:1). It shows in %2.',
            'light' => 'In the light colour scheme: %1',
            'dark' => 'In the dark colour scheme: %1',
        ], $config['paletteWarnings']);
    }

    public function testThePageConfigCanBePrintedInsideAScriptElementAsItIs(): void
    {
        $markup = '<template id="hryvinskyi-cookie-consent-banner"></template></script><script>alert(1)</script>';
        $parts = $this->parts([], $markup);

        $json = $parts['viewModel']->pageConfig();

        self::assertStringNotContainsString('<', $json);
        self::assertStringNotContainsString('>', $json);
        self::assertSame($markup, $this->decoded($json)['templates']);
    }

    public function testEveryBannerAndTextsFieldIsMappedToTheOptionItFeeds(): void
    {
        $fields = $this->decoded($this->parts([])['viewModel']->pageConfig())['fields'];

        self::assertSame([
            self::ID . 'banner_look' => 'look',
            self::ID . 'banner_layout' => 'layout',
            self::ID . 'banner_position' => 'barPosition',
            self::ID . 'banner_corner' => 'corner',
            self::ID . 'banner_scheme' => 'scheme',
            self::ID . 'banner_corners' => 'corners',
            self::ID . 'banner_buttons' => 'buttons',
            self::ID . 'banner_accent' => 'accent',
            self::ID . 'banner_background' => 'backgroundColour',
            self::ID . 'banner_text' => 'textColour',
            self::ID . 'banner_button_text' => 'buttonTextColour',
            self::ID . 'banner_trigger' => 'trigger',
            self::ID . 'banner_z_index' => 'zIndex',
            self::ID . 'texts_privacy_page' => 'privacyUrl',
            self::ID . 'texts_title' => 'textTitle',
            self::ID . 'texts_message' => 'textMessage',
            self::ID . 'texts_accept' => 'textAccept',
            self::ID . 'texts_reject' => 'textReject',
            self::ID . 'texts_choose' => 'textChoose',
            self::ID . 'texts_link' => 'textLink',
            self::ID . 'texts_renewal_title' => 'textRenewalTitle',
            self::ID . 'texts_renewal_message' => 'textRenewalMessage',
            self::ID . 'texts_signal_notice' => 'textSignalNotice',
            self::ID . 'texts_saved' => 'textSaved',
        ], $fields);
    }

    public function testAStoreViewScopeTakesTheStoreViewsTemplatesDefaultsAndInheritedValues(): void
    {
        $parts = $this->parts(['store' => '3']);

        $config = $this->decoded($parts['viewModel']->pageConfig());

        self::assertSame([3], $parts['templates']->asked);
        self::assertSame([3], $parts['defaults']->asked);
        self::assertSame(['textTitle' => 'Title of store 3'], $config['defaults']);
        $call = $parts['inherited']->calls[0] ?? null;
        self::assertNotNull($call);
        self::assertSame(0, $call[0]);
        self::assertSame(3, $call[1]);
        self::assertContains('hryvinskyi_cookie_consent/banner/look', $call[2]);
        self::assertContains('hryvinskyi_cookie_consent/texts/saved', $call[2]);
        self::assertContains('hryvinskyi_cookie_consent/banner/background', $call[2]);
        $inherited = $config['inherited'];
        self::assertIsArray($inherited);
        self::assertSame('inherited at 0/3', $inherited[self::ID . 'banner_look'] ?? null);
        self::assertCount(24, $inherited);
    }

    public function testTheDefaultAndTheWebsiteScopesTakeTheAdminUsersLanguage(): void
    {
        $default = $this->parts([]);
        $defaultConfig = $this->decoded($default['viewModel']->pageConfig());
        $website = $this->parts(['website' => '2']);
        $websiteConfig = $this->decoded($website['viewModel']->pageConfig());

        self::assertSame([0], $default['templates']->asked);
        self::assertSame([0], $default['defaults']->asked);
        self::assertSame([], $defaultConfig['inherited']);
        self::assertSame([0], $website['templates']->asked);
        self::assertSame(2, $website['inherited']->calls[0][0] ?? null);
        $inherited = $websiteConfig['inherited'];
        self::assertIsArray($inherited);
        self::assertSame('inherited at 2/0', $inherited[self::ID . 'texts_title'] ?? null);
    }

    public function testAScopeParameterThatIsNotAnIdIsNoScope(): void
    {
        $parts = $this->parts(['store' => '3x', 'website' => ['2']]);

        $parts['viewModel']->pageConfig();

        self::assertSame([0], $parts['templates']->asked);
        self::assertSame([0, 0], array_slice($parts['inherited']->calls[0] ?? [], 0, 2));
    }

    public function testTheFieldLogicStartsOnThePreviewWithTheRevisionTheFieldsAndEachLooksCorners(): void
    {
        $init = $this->decoded($this->parts([])['viewModel']->fieldsInit());

        self::assertSame(['#' . BannerPreview::ROOT_ID], array_keys($init));
        $component = $init['#' . BannerPreview::ROOT_ID];
        self::assertIsArray($component);
        self::assertSame([BannerPreview::FIELDS_MODULE], array_keys($component));
        self::assertSame([
            'revision' => 4,
            'fields' => [
                'revision' => self::ID . 'general_revision',
                'look' => self::ID . 'banner_look',
                'buttons' => self::ID . 'banner_buttons',
                'corners' => self::ID . 'banner_corners',
                'accent' => self::ID . 'banner_accent',
                'zIndex' => self::ID . 'banner_z_index',
            ],
            'lookCorners' => ['ink' => 'soft', 'contrast' => 'round', 'paper' => 'round'],
        ], $component[BannerPreview::FIELDS_MODULE]);
    }

    public function testTheEntryModuleIsLoadedThroughTheModuleScriptPortWithNoImports(): void
    {
        $parts = $this->parts([]);

        self::assertSame(
            '<script type="module" data-entry="' . BannerPreview::ENTRY . '"></script>',
            $parts['viewModel']->moduleScript()
        );
        self::assertSame([[BannerPreview::ENTRY, []]], $parts['script']->calls);
    }

    public function testTheStylesheetIsThePreviewsOwn(): void
    {
        self::assertSame(
            'https://admin.example/static/Hryvinskyi_CookieConsent/css/banner-preview.css?a=1&b=<2>',
            $this->parts([])['viewModel']->stylesheet()
        );
    }

    /**
     * @param string $json
     * @return array<string, mixed>
     */
    private function decoded(string $json): array
    {
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $config = [];
        foreach ($decoded as $key => $value) {
            $config[(string) $key] = $value;
        }

        return $config;
    }

    /**
     * @param array<string, mixed> $params the request's parameters
     * @param string|null $markup
     * @return array{viewModel: BannerPreview, templates: BannerTemplatesFake, defaults: DefaultBannerTextsFake,
     *     inherited: InheritedValuesFake, script: ModuleScriptFake}
     */
    private function parts(array $params, ?string $markup = null): array
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static fn (string $key): mixed => $params[$key] ?? null
        );
        $templates = $markup === null ? new BannerTemplatesFake() : new BannerTemplatesFake($markup);
        $defaults = new DefaultBannerTextsFake();
        $inherited = new InheritedValuesFake();
        $script = new ModuleScriptFake();

        return [
            'viewModel' => new BannerPreview(
                $request,
                $templates,
                $defaults,
                new PreviewAssetsFake(),
                $inherited,
                new PolicyRevisionFake(4),
                $script,
                new JsonHexTag(),
                new EscaperFake()
            ),
            'templates' => $templates,
            'defaults' => $defaults,
            'inherited' => $inherited,
            'script' => $script,
        ];
    }
}
