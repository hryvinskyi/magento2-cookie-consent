<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\TextHelp\Factory;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailability;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailabilityInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailabilityInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\TextHelpAvailabilityFactoryInterface;

/**
 * Delegates to the generated factory of the text-help availability contract
 */
class AvailabilityFactoryAdapter implements TextHelpAvailabilityFactoryInterface
{
    /**
     * @param TextHelpAvailabilityInterfaceFactory $generated
     */
    public function __construct(private readonly TextHelpAvailabilityInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function available(): TextHelpAvailabilityInterface
    {
        return $this->generated->create(['status' => TextHelpAvailability::Available]);
    }

    /**
     * @inheritDoc
     */
    public function notConfigured(): TextHelpAvailabilityInterface
    {
        return $this->generated->create(['status' => TextHelpAvailability::NotConfigured]);
    }

    /**
     * @inheritDoc
     */
    public function paused(string $reason = ''): TextHelpAvailabilityInterface
    {
        return $this->generated->create(['status' => TextHelpAvailability::Paused, 'reason' => $reason]);
    }

    /**
     * @inheritDoc
     */
    public function pausedWithLink(
        string $reason,
        string $linkLabel,
        string $linkRoute,
        array $linkRouteParams = []
    ): TextHelpAvailabilityInterface {
        return $this->generated->create([
            'status' => TextHelpAvailability::Paused,
            'reason' => $reason,
            'linkLabel' => $linkLabel,
            'linkRoute' => $linkRoute,
            'linkRouteParams' => $linkRouteParams,
        ]);
    }
}
