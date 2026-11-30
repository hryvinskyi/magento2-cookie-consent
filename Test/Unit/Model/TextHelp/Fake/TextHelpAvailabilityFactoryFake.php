<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp\Fake;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailability;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailabilityInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpAvailabilityFactoryInterface;
use Hryvinskyi\CookieConsent\Model\TextHelp\Availability;

/**
 * Builds the module's own availability values, as the container's factory does
 */
class TextHelpAvailabilityFactoryFake implements TextHelpAvailabilityFactoryInterface
{
    public function available(): TextHelpAvailabilityInterface
    {
        return new Availability(TextHelpAvailability::Available);
    }

    public function notConfigured(): TextHelpAvailabilityInterface
    {
        return new Availability(TextHelpAvailability::NotConfigured);
    }

    public function paused(string $reason = ''): TextHelpAvailabilityInterface
    {
        return new Availability(TextHelpAvailability::Paused, $reason);
    }

    public function pausedWithLink(
        string $reason,
        string $linkLabel,
        string $linkRoute,
        array $linkRouteParams = []
    ): TextHelpAvailabilityInterface {
        return new Availability(TextHelpAvailability::Paused, $reason, $linkLabel, $linkRoute, $linkRouteParams);
    }
}
