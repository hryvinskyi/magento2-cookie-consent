<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\Data\GuardMode;
use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\OwnStorageNamesInterface;
use Hryvinskyi\CookieConsent\Model\Config\GuardSettingsInterface;

/**
 * The browser's cookie guard: the part that holds back a cookie or a local or session storage key a script writes
 * when the visitor has not allowed its category
 *
 * The same guard as the server's, switched by the same setting: on the page of a store whose guard mode is not
 * off. Its slice is exactly `{"mode": "declared" | "strict", "unknown": "<category code>", "own": [["<storage kind>",
 * "<prefix>"], …]}` — the mode, the category a name no declared tracker matches is treated as under the strict mode,
 * resolved by the same rule the server applies, so both halves treat an undeclared name alike, and the prefixes of
 * the module's own keys only a tester's browser holds, which the store never declares and the guard lets through.
 * The parser refuses an empty category, so the slice carries the resolved one under either mode. It tells declared
 * names from undeclared ones with the matcher the runtime builds from the `pattern` library's slice, so it is one of
 * that library's users. When the store's
 * policy cannot be built the slice throws, and the part is left off the page.
 */
class CookieGuardPart implements RuntimePartInterface
{
    public const CODE = 'guard-cookie';
    public const FILE_ID = 'Hryvinskyi_CookieConsent::js/runtime/guard-cookie.js';

    /**
     * @param GuardSettingsInterface $settings
     * @param StorefrontPolicyInterface $policies
     * @param OwnStorageNamesInterface $own
     */
    public function __construct(
        private readonly GuardSettingsInterface $settings,
        private readonly StorefrontPolicyInterface $policies,
        private readonly OwnStorageNamesInterface $own
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getFileId(): string
    {
        return self::FILE_ID;
    }

    /**
     * Whether the store's guard mode is not off
     *
     * @param int $storeId
     * @return bool
     */
    public function isActive(int $storeId): bool
    {
        return $this->settings->getMode($storeId) !== GuardMode::Off;
    }

    /**
     * The mode, the category an undeclared name is treated as, and the module's own prefixes the guard lets through
     *
     * @param int $storeId
     * @return array{mode: string, unknown: string, own: list<array{0: string, 1: string}>}
     * @throws \Hryvinskyi\CookieConsent\Api\Exception\PolicyUnavailableException
     */
    public function config(int $storeId): array
    {
        $own = [];
        foreach ($this->own->testerPrefixes() as $tester) {
            $own[] = [$tester['kind']->value, $tester['prefix']];
        }

        return [
            'mode' => $this->settings->getMode($storeId)->value,
            'unknown' => $this->settings->getUnknownCategory($storeId, $this->policies->forStore($storeId)),
            'own' => $own,
        ];
    }
}
