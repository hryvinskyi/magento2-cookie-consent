<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTracker;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;

/**
 * Stands in for the generated factory of the catalogue entry contract: builds the real entry from the named
 * arguments, injecting the two grammars as the container would, and keeps every array it was handed
 *
 * Load it only after GeneratedCatalogFactoryStandIn::standIn() ran.
 */
class KnownTrackerInterfaceFactoryFake extends KnownTrackerInterfaceFactory
{
    /**
     * @var list<array<string, mixed>>
     */
    public array $created = [];

    public function __construct()
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data = []): KnownTrackerInterface
    {
        $this->created[] = $data;
        $kind = $data['storageKind'] ?? null;

        return new KnownTracker(
            new TrackerPatternFactoryFake(),
            new CategoryCodeGrammar(),
            self::text($data, 'pattern'),
            $kind instanceof StorageKind ? $kind : StorageKind::Cookie,
            self::text($data, 'categoryCode'),
            self::text($data, 'provider'),
            self::text($data, 'providerUrl'),
            self::text($data, 'purposePhrase'),
            self::text($data, 'retentionPhrase'),
            ($data['required'] ?? false) === true
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function text(array $data, string $key): string
    {
        $value = $data[$key] ?? '';

        return is_string($value) ? $value : '';
    }
}
