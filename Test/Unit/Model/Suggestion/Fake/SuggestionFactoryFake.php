<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\ObservationInterface;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Api\SuggestionFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Suggestion\Suggestion;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;

/**
 * Builds the real suggestion, with the real pattern and code grammars, as the container's factory would
 */
class SuggestionFactoryFake implements SuggestionFactoryInterface
{
    /**
     * How many suggestions it was asked for
     *
     * @var int
     */
    public int $calls = 0;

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
        ++$this->calls;

        return new Suggestion(
            new TrackerPatternFactoryFake(),
            new CategoryCodeGrammar(),
            $observation,
            $advisor,
            $categoryCode,
            $pattern,
            $confidence,
            $estimated,
            $provider,
            $providerUrl,
            $purpose,
            $retention
        );
    }
}
