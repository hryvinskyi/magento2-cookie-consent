<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Api\Data\ObservationDraftInterface;
use Hryvinskyi\CookieConsent\Api\ObservationDraftFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Observation\Decision\ObservationDraft;

/**
 * Creates drafts as the module's own class
 */
class DraftFactoryFake implements ObservationDraftFactoryInterface
{
    public function create(
        string $categoryCode,
        string $pattern = '',
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = '',
        bool $holdBackHost = false
    ): ObservationDraftInterface {
        return new ObservationDraft(
            $categoryCode,
            $pattern,
            $provider,
            $providerUrl,
            $purpose,
            $retention,
            $holdBackHost
        );
    }
}
