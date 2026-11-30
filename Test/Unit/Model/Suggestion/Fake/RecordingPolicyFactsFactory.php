<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Model\Suggestion\PolicyFacts;
use Hryvinskyi\CookieConsent\Model\Suggestion\PolicyFactsFactory;

/**
 * Stands in for the generated factory of the policy facts: keeps every array it was handed and builds real facts
 * for the day it names over a deciding world's fakes, as the container would hand them their ports
 *
 * Load it only after GeneratedSuggestionFactoryStandIn::standIn() ran.
 */
class RecordingPolicyFactsFactory extends PolicyFactsFactory
{
    /**
     * @var list<array<string, mixed>>
     */
    public array $created = [];

    public function __construct(private readonly DecidingWorld $world)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data = []): PolicyFacts
    {
        $this->created[] = $data;
        $day = $data['day'] ?? null;

        return $this->world->create(is_string($day) ? $day : '');
    }
}
