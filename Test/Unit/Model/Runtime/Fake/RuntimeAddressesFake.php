<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake;

use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAddressesInterface;

/**
 * Fixed addresses
 */
class RuntimeAddressesFake implements RuntimeAddressesInterface
{
    public const SCRIPT = 'https://shop.example/static/frontend/Hryvinskyi_CookieConsent/js/runtime.js?v=1';

    /**
     * @param array{decisions: string, observations: string, declaration: string} $endpoints
     * @param array{modules: array{banner: string, preferences: string, declaration: string, embed: string,
     *     trigger: string}, styles: string} $ui
     */
    public function __construct(
        private readonly array $endpoints = [
            'decisions' => 'https://shop.example/rest/default/V1/cookie-consent/decisions',
            'observations' => 'https://shop.example/rest/default/V1/cookie-consent/observations',
            'declaration' => 'https://shop.example/cookie-consent/ui/declaration',
        ],
        private readonly array $ui = [
            'modules' => [
                'banner' => 'https://shop.example/static/banner.js',
                'preferences' => 'https://shop.example/static/preferences.js',
                'declaration' => 'https://shop.example/static/declaration.js',
                'embed' => 'https://shop.example/static/embed.js',
                'trigger' => 'https://shop.example/static/trigger.js',
            ],
            'styles' => 'https://shop.example/static/cookie-consent.css',
        ]
    ) {
    }

    public function endpoints(int $storeId): array
    {
        return $this->endpoints;
    }

    public function ui(): array
    {
        return $this->ui;
    }

    public function script(): string
    {
        return self::SCRIPT;
    }
}
