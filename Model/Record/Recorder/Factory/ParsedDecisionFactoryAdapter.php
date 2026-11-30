<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Record\Recorder\Factory;

use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\DecisionSource;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\ParsedDecision;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\ParsedDecisionFactory;
use Hryvinskyi\CookieConsent\Model\Record\Recorder\ParsedDecisionFactoryInterface;

/**
 * Delegates to the generated factory of the parsed decision
 *
 * A replaced consent that is absent is left out of the arguments rather than passed as null, so the decision's own
 * default applies whichever object manager builds it.
 */
class ParsedDecisionFactoryAdapter implements ParsedDecisionFactoryInterface
{
    /**
     * @param ParsedDecisionFactory $generated
     */
    public function __construct(private readonly ParsedDecisionFactory $generated)
    {
    }

    /**
     * @inheritDoc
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
    ): ParsedDecision {
        $data = [
            'consentId' => $consentId,
            'method' => $method,
            'codes' => $codes,
            'revision' => $revision,
            'decidedAt' => $decidedAt,
            'policyHash' => $policyHash,
            'source' => $source,
            'page' => $page,
        ];
        if ($replacesId !== null) {
            $data['replacesId'] = $replacesId;
        }

        return $this->generated->create($data);
    }
}
