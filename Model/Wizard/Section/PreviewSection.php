<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Section;

use Hryvinskyi\CookieConsent\Model\Banner\BannerTemplatesInterface;
use Hryvinskyi\CookieConsent\Model\Banner\DefaultBannerTextsInterface;
use Hryvinskyi\CookieConsent\Model\Banner\Preview\PreviewAssetsInterface;
use Hryvinskyi\CookieConsent\Model\Locale\ScopeLocalesInterface;
use Hryvinskyi\CookieConsent\Model\Wizard\DataSectionInterface;
use Psr\Log\LoggerInterface;

/**
 * What the wizard's banner preview is drawn from
 *
 * `{"host": specifier, "banner", "trigger", "styles": address, "languages": {"<locale>": wording},
 * "fallback": wording}` where a wording is `{"templates": markup, "texts": {"<option key>": text}}`:
 * - the bare specifier the page's import map gives the preview host;
 * - the addresses of the storefront's banner module, trigger module and stylesheet, for the admin's area;
 * - for each locale a store view has, the markup of the banner's and the trigger's templates as that store view's
 *   storefront prints them, and the wording each banner text shows there while it is empty; the store view with the
 *   lowest id speaks for its locale;
 * - the same in the admin user's language, for a scope whose locale no store view has.
 *
 * Templates and wording come from the same renderers as the configuration page's preview. A store view whose
 * language cannot be entered is logged and left to the fallback. Nothing here is private: it is the same for every
 * admin.
 */
class PreviewSection implements DataSectionInterface
{
    public const KEY = 'preview';

    private const ADMIN_STORE_ID = 0;
    private const STORE_SCOPE = '/^store:(\d+)$/D';

    /**
     * @param PreviewAssetsInterface $assets
     * @param BannerTemplatesInterface $templates
     * @param DefaultBannerTextsInterface $defaults
     * @param ScopeLocalesInterface $scopeLocales
     * @param LoggerInterface $logger
     * @param string $hostSpecifier the specifier the wizard's import map gives the preview host
     */
    public function __construct(
        private readonly PreviewAssetsInterface $assets,
        private readonly BannerTemplatesInterface $templates,
        private readonly DefaultBannerTextsInterface $defaults,
        private readonly ScopeLocalesInterface $scopeLocales,
        private readonly LoggerInterface $logger,
        private readonly string $hostSpecifier
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getKey(): string
    {
        return self::KEY;
    }

    /**
     * @inheritDoc
     *
     * @return array{
     *     host: string,
     *     banner: string,
     *     trigger: string,
     *     styles: string,
     *     languages: array<string, array{templates: string, texts: array<string, string>}>|object,
     *     fallback: array{templates: string, texts: array<string, string>}
     * }
     * @throws \Magento\Framework\Exception\LocalizedException a file cannot be resolved
     * @throws \RuntimeException the admin user's language could not be entered
     */
    public function getData(): array
    {
        $addresses = $this->assets->addresses();
        $languages = [];
        foreach ($this->storesByLocale() as $locale => $storeId) {
            try {
                $languages[$locale] = $this->wording($storeId);
            } catch (\RuntimeException $failure) {
                $this->logger->error(
                    'The banner preview shows a store view\'s language in the admin\'s: it could not be entered.',
                    ['store' => $storeId, 'locale' => $locale, 'exception' => $failure]
                );
            }
        }

        return [
            'host' => $this->hostSpecifier,
            'banner' => $addresses['banner'],
            'trigger' => $addresses['trigger'],
            'styles' => $addresses['styles'],
            'languages' => $languages === [] ? (object) [] : $languages,
            'fallback' => $this->wording(self::ADMIN_STORE_ID),
        ];
    }

    /**
     * Each locale a store view has, to the store view with the lowest id that has it
     *
     * @return array<string, int>
     */
    private function storesByLocale(): array
    {
        $stores = [];
        foreach ($this->scopeLocales->locales() as $scopeId => $locale) {
            if (preg_match(self::STORE_SCOPE, (string) $scopeId, $match) !== 1) {
                continue;
            }
            $storeId = (int) $match[1];
            $stores[$locale] = min($stores[$locale] ?? $storeId, $storeId);
        }

        return $stores;
    }

    /**
     * The templates and the empty texts' wording of one store view, or of the admin user's language for store 0
     *
     * @param int $storeId
     * @return array{templates: string, texts: array<string, string>}
     * @throws \RuntimeException the store view's language could not be entered
     */
    private function wording(int $storeId): array
    {
        return [
            'templates' => $this->templates->markup($storeId),
            'texts' => $this->defaults->forStore($storeId),
        ];
    }
}
