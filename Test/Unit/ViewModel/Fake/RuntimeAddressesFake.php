<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Fake;

use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAddressesInterface;

/**
 * Addresses under a base that names the store asked about, and a record of the stores whose endpoints were asked for
 */
class RuntimeAddressesFake implements RuntimeAddressesInterface
{
    /**
     * @var list<int>
     */
    public array $asked = [];

    public function endpoints(int $storeId): array
    {
        $this->asked[] = $storeId;
        $base = 'https://shop.example/store-' . $storeId . '/';

        return [
            'decisions' => $base . 'rest/default/V1/cookie-consent/decisions',
            'observations' => $base . 'rest/default/V1/cookie-consent/observations',
            'declaration' => $base . 'cookie-consent/ui/declaration',
        ];
    }

    public function ui(): array
    {
        return [
            'modules' => [
                'banner' => 'https://shop.example/static/banner.js',
                'preferences' => 'https://shop.example/static/preferences.js',
                'declaration' => 'https://shop.example/static/declaration.js',
                'embed' => 'https://shop.example/static/embed.js',
                'trigger' => 'https://shop.example/static/trigger.js',
            ],
            'styles' => 'https://shop.example/static/cookie-consent.css',
        ];
    }

    public function script(int $storeId, string $fingerprint): string
    {
        return 'https://shop.example/store-' . $storeId . '/cookie-consent/runtime/script/h/' . $fingerprint;
    }
}
