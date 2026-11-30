<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Record\Recorder\Fake;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\ParsedDecision;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\ParsedDecisionFactoryInterface;

/**
 * Builds the real parsed decision, as the container's factory would
 */
class ParsedDecisionFactoryFake implements ParsedDecisionFactoryInterface
{
    public function create(
        string $consentId,
        ?string $replacesId,
        DecisionMethod $method,
        array $codes,
        int $revision,
        int $decidedAt,
        string $policyHash,
        DecisionSource $source,
        string $page
    ): ParsedDecision {
        return new ParsedDecision(
            $consentId,
            $method,
            $codes,
            $revision,
            $decidedAt,
            $policyHash,
            $source,
            $page,
            $replacesId
        );
    }
}
