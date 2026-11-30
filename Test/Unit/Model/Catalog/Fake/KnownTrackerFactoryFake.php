<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Catalog\Fake;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\KnownTrackerFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Catalog\KnownTracker;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;

/**
 * Builds the real catalogue entry, with the real pattern and code grammars, as the container's factory would
 */
class KnownTrackerFactoryFake implements KnownTrackerFactoryInterface
{
    public function create(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider,
        string $providerUrl,
        string $purposePhrase,
        string $retentionPhrase,
        bool $required
    ): KnownTrackerInterface {
        return new KnownTracker(
            new TrackerPatternFactoryFake(),
            new CategoryCodeGrammar(),
            $pattern,
            $kind,
            $categoryCode,
            $provider,
            $providerUrl,
            $purposePhrase,
            $retentionPhrase,
            $required
        );
    }

    /**
     * A valid entry, for tests that need some entry of a kind and pattern
     */
    public function entry(
        string $pattern,
        StorageKind $kind = StorageKind::Cookie,
        string $categoryCode = 'preferences',
        bool $required = false
    ): KnownTrackerInterface {
        if ($required) {
            $categoryCode = KnownTrackerInterface::ESSENTIAL_CATEGORY_CODE;
        }

        return $this->create($pattern, $kind, $categoryCode, 'Shop', '', 'Keeps a choice.', '1 year', $required);
    }
}
