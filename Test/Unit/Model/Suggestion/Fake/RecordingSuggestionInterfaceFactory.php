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
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Suggestion\Suggestion;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\TrackerPatternFactoryFake;

/**
 * Stands in for the generated factory of the suggestion contract: keeps every array it was handed and builds the
 * real suggestion from it, injecting the two grammars as the container would
 *
 * Load it only after GeneratedSuggestionFactoryStandIn::standIn() ran.
 */
class RecordingSuggestionInterfaceFactory extends SuggestionInterfaceFactory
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
    public function create(array $data = []): SuggestionInterface
    {
        $this->created[] = $data;
        $observation = $data['observation'] ?? null;
        $confidence = $data['confidence'] ?? null;

        return new Suggestion(
            new TrackerPatternFactoryFake(),
            new CategoryCodeGrammar(),
            $observation instanceof ObservationInterface ? $observation : Observations::observation(0, 'none'),
            self::text($data, 'advisor'),
            self::text($data, 'categoryCode'),
            self::text($data, 'pattern'),
            is_float($confidence) ? $confidence : -1.0,
            ($data['estimated'] ?? false) === true,
            self::text($data, 'provider'),
            self::text($data, 'providerUrl'),
            self::text($data, 'purpose'),
            self::text($data, 'retention')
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
