<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\AdviceInterface;
use Hryvinskyi\CookieConsent\Api\Data\AdviceInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\Data\AdviceOutcome;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\Advice;

/**
 * Stands in for the generated factory of the advice contract: keeps every array it was handed and builds the real
 * advice from it, a missing key taking the parameter's default as the container's would
 *
 * Load it only after GeneratedSuggestionFactoryStandIn::standIn() ran.
 */
class RecordingAdviceInterfaceFactory extends AdviceInterfaceFactory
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
    public function create(array $data = []): AdviceInterface
    {
        $this->created[] = $data;
        $outcome = $data['outcome'] ?? null;
        $suggestion = $data['suggestion'] ?? null;

        return new Advice(
            $outcome instanceof AdviceOutcome ? $outcome : AdviceOutcome::Nothing,
            $suggestion instanceof SuggestionInterface ? $suggestion : null
        );
    }
}
