<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Decision\Factory;

use Hryvinskyi\CookieConsent\Api\Data\ObservationDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationDraftInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\ObservationDraftFactoryInterface;

/**
 * Delegates to the generated factory of the declaration draft contract
 */
class ObservationDraftFactoryAdapter implements ObservationDraftFactoryInterface
{
    /**
     * @param ObservationDraftInterfaceFactory $generated
     */
    public function __construct(private readonly ObservationDraftInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $categoryCode,
        string $pattern = '',
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = '',
        bool $holdBackHost = false
    ): ObservationDraftInterface {
        return $this->generated->create([
            'categoryCode' => $categoryCode,
            'pattern' => $pattern,
            'provider' => $provider,
            'providerUrl' => $providerUrl,
            'purpose' => $purpose,
            'retention' => $retention,
            'holdBackHost' => $holdBackHost,
        ]);
    }
}
