<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion\Factory;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\SuggestionFactoryInterface;

/**
 * Delegates to the generated factory of the suggestion contract
 */
class SuggestionFactoryAdapter implements SuggestionFactoryInterface
{
    /**
     * @param SuggestionInterfaceFactory $generated
     */
    public function __construct(private readonly SuggestionInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        ObservationInterface $observation,
        string $advisor,
        string $categoryCode,
        string $pattern,
        float $confidence,
        bool $estimated,
        string $provider = '',
        string $providerUrl = '',
        string $purpose = '',
        string $retention = ''
    ): SuggestionInterface {
        return $this->generated->create([
            'observation' => $observation,
            'advisor' => $advisor,
            'categoryCode' => $categoryCode,
            'pattern' => $pattern,
            'confidence' => $confidence,
            'estimated' => $estimated,
            'provider' => $provider,
            'providerUrl' => $providerUrl,
            'purpose' => $purpose,
            'retention' => $retention,
        ]);
    }
}
