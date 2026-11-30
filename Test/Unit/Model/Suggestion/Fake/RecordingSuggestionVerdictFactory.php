<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionVerdict;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionVerdictFactory;
use Hryvinskyi\CookieConsent\Model\Suggestion\WaitReason;

/**
 * Stands in for the generated factory of the verdict: keeps every array it was handed and builds the real verdict
 * from it
 *
 * Load it only after GeneratedSuggestionFactoryStandIn::standIn() ran.
 */
class RecordingSuggestionVerdictFactory extends SuggestionVerdictFactory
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
    public function create(array $data = []): SuggestionVerdict
    {
        $this->created[] = $data;
        $kind = $data['kind'] ?? null;
        $reason = $data['reason'] ?? null;
        $suggestion = $data['suggestion'] ?? null;

        return new SuggestionVerdict(
            is_string($kind) ? $kind : '',
            $reason instanceof WaitReason ? $reason : null,
            $suggestion instanceof SuggestionInterface ? $suggestion : null
        );
    }
}
