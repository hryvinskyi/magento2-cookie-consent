<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion\Factory;

use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionVerdict;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionVerdictFactory;
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionVerdictFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\WaitReason;

/**
 * Delegates to the generated factory of the verdict; a key with nothing to carry is left out
 */
class SuggestionVerdictFactoryAdapter implements SuggestionVerdictFactoryInterface
{
    /**
     * @param SuggestionVerdictFactory $generated
     */
    public function __construct(private readonly SuggestionVerdictFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function declareSuggestion(SuggestionInterface $suggestion): SuggestionVerdict
    {
        return $this->generated->create(['kind' => SuggestionVerdict::DECLARE, 'suggestion' => $suggestion]);
    }

    /**
     * @inheritDoc
     */
    public function close(): SuggestionVerdict
    {
        return $this->generated->create(['kind' => SuggestionVerdict::CLOSE]);
    }

    /**
     * @inheritDoc
     */
    public function wait(WaitReason $reason): SuggestionVerdict
    {
        return $this->generated->create(['kind' => SuggestionVerdict::WAIT, 'reason' => $reason]);
    }
}
