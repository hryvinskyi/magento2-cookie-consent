<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Recorder;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;

/**
 * Creates parsed decisions
 */
interface ParsedDecisionFactoryInterface
{
    /**
     * A parsed decision from values already checked
     *
     * @param string $consentId
     * @param string|null $replacesId
     * @param DecisionMethod $method
     * @param list<string> $codes
     * @param int $revision
     * @param int $decidedAt
     * @param string $policyHash
     * @param DecisionSource $source
     * @param string $page
     * @return ParsedDecision
     */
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
    ): ParsedDecision;
}
