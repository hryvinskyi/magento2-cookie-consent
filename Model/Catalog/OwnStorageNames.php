<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Check\CheckClassifierInterface;
use Hryvinskyi\CookieConsent\Model\Cookie\ConsentCookieNamesInterface;

/**
 * The module's own cookies and storage keys
 *
 * The consent cookie's names are settings, read from the consent cookie names on each call. The storage keys are
 * the ones the storefront runtime's receipt store, observer, rule-hit and visit reporters and the declaration
 * widget's withdrawal notice write. A tester's browser also holds the consent cookie of a test request, the test
 * mode marker, and the storefront check's session keys, which all start with the check's own prefix.
 *
 * @phpstan-import-type OwnName from OwnStorageNamesInterface
 */
class OwnStorageNames implements OwnStorageNamesInterface
{
    /** The consent cookie's phrases: purpose, retention */
    private const CONSENT_COOKIE = [
        'Remembers which kinds of cookies you allowed.',
        'Until your choice expires',
    ];

    /**
     * The storage keys a visitor's browser may hold: storage kind, key, purpose phrase, retention phrase
     *
     * @var list<array{0: StorageKind, 1: string, 2: string, 3: string}>
     */
    private const STORAGE_KEYS = [
        [
            StorageKind::LocalStorage,
            'hryvinskyi_cookie_consent_pending',
            'Keeps your privacy choice until the store confirms it has recorded it.',
            'Until the store confirms',
        ],
        [
            StorageKind::SessionStorage,
            'hryvinskyi_cookie_consent_observed',
            'Remembers which unknown cookie names were already reported to the store.',
            'Session',
        ],
        [
            StorageKind::SessionStorage,
            'hryvinskyi_cookie_consent_rule_hits',
            'Remembers which blocking rules were already reported to the store.',
            'Session',
        ],
        [
            StorageKind::SessionStorage,
            'hryvinskyi_cookie_consent_visit',
            'Remembers that this visit was already counted.',
            'Session',
        ],
        [
            StorageKind::SessionStorage,
            'hryvinskyi-cc-withdrawn',
            'Shows once, on the next page, that your consent was withdrawn.',
            'Session',
        ],
    ];

    /**
     * @param ConsentCookieNamesInterface $cookieNames
     */
    public function __construct(private readonly ConsentCookieNamesInterface $cookieNames)
    {
    }

    /**
     * @inheritDoc
     */
    public function declared(): array
    {
        [$purpose, $retention] = self::CONSENT_COOKIE;
        $names = [[
            'kind' => StorageKind::Cookie,
            'name' => $this->cookieNames->configured(),
            'purpose' => $purpose,
            'retention' => $retention,
        ]];
        foreach (self::STORAGE_KEYS as [$kind, $name, $purpose, $retention]) {
            $names[] = ['kind' => $kind, 'name' => $name, 'purpose' => $purpose, 'retention' => $retention];
        }

        return $names;
    }

    /**
     * @inheritDoc
     */
    public function covers(StorageKind $kind, string $name): bool
    {
        foreach ($this->declared() as $own) {
            if ($own['kind'] === $kind && $own['name'] === $name) {
                return true;
            }
        }

        if ($kind === StorageKind::Cookie) {
            return $name === $this->cookieNames->testVariant() || $name === $this->cookieNames->marker();
        }
        foreach ($this->testerPrefixes() as $tester) {
            if ($tester['kind'] === $kind && str_starts_with($name, $tester['prefix'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function testerPrefixes(): array
    {
        return [['kind' => StorageKind::SessionStorage, 'prefix' => CheckClassifierInterface::OWN_PREFIX]];
    }
}
