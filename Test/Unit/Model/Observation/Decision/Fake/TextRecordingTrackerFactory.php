<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Decision\Fake;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Model\Observation\Fake\TrackerFactoryFake;

/**
 * The tracker factory fake, keeping every argument a tracker declared from an observation was created with
 */
class TextRecordingTrackerFactory extends TrackerFactoryFake
{
    /**
     * @var list<array<string, string>>
     */
    public array $observedWith = [];

    public function observed(
        string $pattern,
        StorageKind $kind,
        string $categoryCode,
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = ''
    ): TrackerInterface {
        $this->observedWith[] = [
            'pattern' => $pattern,
            'kind' => $kind->value,
            'category' => $categoryCode,
            'provider' => $provider,
            'provider_url' => $providerUrl,
            'purpose' => $purpose,
            'retention' => $retention,
        ];

        return parent::observed($pattern, $kind, $categoryCode, $provider, $providerUrl, $purpose, $retention);
    }
}
