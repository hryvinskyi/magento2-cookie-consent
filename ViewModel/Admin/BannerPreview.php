<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel\Admin;

use Hryvinskyi\AdminUi\Api\Page\ModuleScriptInterface;
use Hryvinskyi\CookieConsent\Api\Data\BannerLook;
use Hryvinskyi\CookieConsent\Api\PolicyRevisionInterface;
use Hryvinskyi\CookieConsent\Model\Banner\BannerTemplatesInterface;
use Hryvinskyi\CookieConsent\Model\Banner\CmsPrivacyPage;
use Hryvinskyi\CookieConsent\Model\Banner\DefaultBannerTexts;
use Hryvinskyi\CookieConsent\Model\Banner\DefaultBannerTextsInterface;
use Hryvinskyi\CookieConsent\Model\Banner\Preview\InheritedValuesInterface;
use Hryvinskyi\CookieConsent\Model\Banner\Preview\PreviewAssetsInterface;
use Hryvinskyi\CookieConsent\Model\Config\BannerColours;
use Hryvinskyi\CookieConsent\Model\Config\BannerSettings;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Escaper;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the configuration page's banner preview prints: its page config, the field logic's config, the tag that loads
 * its entry module and its own stylesheet
 *
 * The page config is
 * `{"host", "banner", "trigger", "styles": address, "templates": markup, "defaults": {text key: wording},
 * "fields": {form element id: option key}, "inherited": {form element id: value}, "failureText": text,
 * "paletteWarnings": {"text", "buttons", "primary", "light", "dark": text}}`: the addresses of the preview host and of
 * the storefront's banner module, trigger module and stylesheet; the markup of the storefront's two templates; what
 * each banner text shows while its field is empty; the id of every Banner and Texts field's form element with the
 * `BannerOptions` key it feeds (the privacy page field feeds `privacyUrl`, the three own colours their colour keys);
 * what each of those fields inherits at the page's scope (nothing at the default scope); the line shown when the
 * preview cannot be drawn; and the warning shown under the preview for each own colour the banner replaces because it
 * reads poorly: one sentence per pair, the text on the background, the buttons' text and the main button's text, with
 * `%1` for the pair's contrast ratio and `%2` for the colour shown instead, and the two sentences, `%1` the warning,
 * that name the colour scheme variant a warning holds in. The page fills the placeholders in and shows the result as
 * text. The field logic's config is
 * `{"revision": the current revision, "fields": {role: form element id}, "lookCorners": {look: its own shape}}`.
 * Templates and defaults are in the configured store view's language when the page is scoped to a store view,
 * otherwise in the admin user's. Nothing in either is private: the same for every admin of that scope.
 */
class BannerPreview implements ArgumentInterface
{
    /**
     * The page's entry module
     */
    public const ENTRY = 'Hryvinskyi_CookieConsent::js/config/banner-preview-page.js';

    /**
     * The field logic's module, as the platform's module loader names it
     */
    public const FIELDS_MODULE = 'Hryvinskyi_CookieConsent/js/config/banner-fields';

    /**
     * The preview bar's and box's own styles
     */
    public const PAGE_STYLES = 'Hryvinskyi_CookieConsent::css/banner-preview.css';

    /**
     * The id of the element the preview is drawn in, which the field logic is started on
     */
    public const ROOT_ID = 'hryvinskyi-cookie-consent-preview';

    private const REVISION_PATH = 'hryvinskyi_cookie_consent/general/revision';

    /**
     * Each Banner and Texts setting that the preview follows, by path, to the option key it feeds
     */
    private const OPTION_PATHS = [
        BannerSettings::XML_PATH_LOOK => 'look',
        BannerSettings::XML_PATH_LAYOUT => 'layout',
        BannerSettings::XML_PATH_BAR_POSITION => 'barPosition',
        BannerSettings::XML_PATH_CORNER => 'corner',
        BannerSettings::XML_PATH_SCHEME => 'scheme',
        BannerSettings::XML_PATH_CORNERS => 'corners',
        BannerSettings::XML_PATH_BUTTONS => 'buttons',
        BannerSettings::XML_PATH_ACCENT => 'accent',
        BannerColours::XML_PATH_BACKGROUND => 'backgroundColour',
        BannerColours::XML_PATH_TEXT => 'textColour',
        BannerColours::XML_PATH_BUTTON_TEXT => 'buttonTextColour',
        BannerSettings::XML_PATH_TRIGGER => 'trigger',
        BannerSettings::XML_PATH_STACKING_LEVEL => 'zIndex',
        CmsPrivacyPage::XML_PATH_PAGE => 'privacyUrl',
    ];

    /**
     * Each field the field logic acts on, by its role, to its setting's path
     */
    private const LOGIC_PATHS = [
        'revision' => self::REVISION_PATH,
        'look' => BannerSettings::XML_PATH_LOOK,
        'buttons' => BannerSettings::XML_PATH_BUTTONS,
        'corners' => BannerSettings::XML_PATH_CORNERS,
        'accent' => BannerSettings::XML_PATH_ACCENT,
        'zIndex' => BannerSettings::XML_PATH_STACKING_LEVEL,
    ];

    /**
     * @param RequestInterface $request
     * @param BannerTemplatesInterface $templates
     * @param DefaultBannerTextsInterface $defaults
     * @param PreviewAssetsInterface $assets
     * @param InheritedValuesInterface $inherited
     * @param PolicyRevisionInterface $revision
     * @param ModuleScriptInterface $moduleScript
     * @param JsonHexTag $json
     * @param Escaper $escaper
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly BannerTemplatesInterface $templates,
        private readonly DefaultBannerTextsInterface $defaults,
        private readonly PreviewAssetsInterface $assets,
        private readonly InheritedValuesInterface $inherited,
        private readonly PolicyRevisionInterface $revision,
        private readonly ModuleScriptInterface $moduleScript,
        private readonly JsonHexTag $json,
        private readonly Escaper $escaper
    ) {
    }

    /**
     * The escaper the template prints every value through
     *
     * @return Escaper
     */
    public function escaper(): Escaper
    {
        return $this->escaper;
    }

    /**
     * The page config, as JSON that can be printed inside a script element as it is
     *
     * @return string
     * @throws \RuntimeException the configured store view's language could not be entered
     * @throws \Magento\Framework\Exception\LocalizedException a file cannot be resolved
     */
    public function pageConfig(): string
    {
        $storeId = $this->scopeId('store');
        $paths = self::OPTION_PATHS + array_flip(DefaultBannerTexts::PATHS);
        $fields = [];
        foreach ($paths as $path => $key) {
            $fields[$this->elementId($path)] = $key;
        }
        $inherited = [];
        foreach ($this->inherited->at($this->scopeId('website'), $storeId, array_keys($paths)) as $path => $value) {
            $inherited[$this->elementId($path)] = $value;
        }

        return $this->json->serialize($this->assets->addresses() + [
            'templates' => $this->templates->markup($storeId),
            'defaults' => $this->defaults->forStore($storeId),
            'fields' => $fields,
            'inherited' => $inherited,
            'failureText' => (string) __('The preview could not be drawn. The settings below work as usual.'),
            'paletteWarnings' => $this->paletteWarnings(),
        ]);
    }

    /**
     * The module-loader declaration that starts the field logic on the preview's element, as printable JSON
     *
     * The JSON can be printed inside a script element as it is.
     *
     * @return string
     */
    public function fieldsInit(): string
    {
        $fields = [];
        foreach (self::LOGIC_PATHS as $role => $path) {
            $fields[$role] = $this->elementId($path);
        }
        $lookCorners = [];
        foreach (BannerLook::cases() as $look) {
            $lookCorners[$look->value] = $look->ownCorners()->value;
        }

        return $this->json->serialize([
            '#' . self::ROOT_ID => [
                self::FIELDS_MODULE => [
                    'revision' => $this->revision->current(),
                    'fields' => $fields,
                    'lookCorners' => $lookCorners,
                ],
            ],
        ]);
    }

    /**
     * The tags that load the page's entry module, printed through the platform's secure renderer
     *
     * @return string
     * @throws \Magento\Framework\Exception\LocalizedException the entry cannot be resolved
     */
    public function moduleScript(): string
    {
        return $this->moduleScript->render(self::ENTRY, []);
    }

    /**
     * The address of the preview bar's and box's stylesheet
     *
     * @return string
     * @throws \Magento\Framework\Exception\LocalizedException the stylesheet cannot be resolved
     */
    public function stylesheet(): string
    {
        return $this->assets->address(self::PAGE_STYLES);
    }

    /**
     * The warnings about own colour pairs that read poorly, translated with their placeholders left for the page
     *
     * One sentence per pair, and the two sentences that name a colour scheme variant.
     *
     * @return array<string, string>
     */
    private function paletteWarnings(): array
    {
        return [
            'text' => (string) __(
                'Text on this background is hard to read (%1:1, needs 4.5:1). The banner shows it in %2.'
            ),
            'buttons' => (string) __(
                'Button text on the buttons is hard to read (%1:1, needs 4.5:1). The buttons show it in %2.'
            ),
            'primary' => (string) __(
                'Button text on the main button is hard to read (%1:1, needs 4.5:1). It shows in %2.'
            ),
            'light' => (string) __('In the light colour scheme: %1'),
            'dark' => (string) __('In the dark colour scheme: %1'),
        ];
    }

    /**
     * The website or the store view the page is scoped to, by the request's parameter; 0 for none
     *
     * @param string $parameter `website` or `store`
     * @return int
     */
    private function scopeId(string $parameter): int
    {
        $id = $this->request->getParam($parameter);

        return is_scalar($id) && ctype_digit((string) $id) ? (int) $id : 0;
    }

    /**
     * The id of a setting's form element on its section's page
     *
     * @param string $path
     * @return string
     */
    private function elementId(string $path): string
    {
        return str_replace('/', '_', $path);
    }
}
