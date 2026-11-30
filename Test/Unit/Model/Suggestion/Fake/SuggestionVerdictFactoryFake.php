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
use Hryvinskyi\CookieConsent\Model\Suggestion\SuggestionVerdictFactoryInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\WaitReason;

/**
 * Builds the real verdict, as the container's factory would
 */
class SuggestionVerdictFactoryFake implements SuggestionVerdictFactoryInterface
{
    public function declareSuggestion(SuggestionInterface $suggestion): SuggestionVerdict
    {
        return new SuggestionVerdict(SuggestionVerdict::DECLARE, null, $suggestion);
    }

    public function close(): SuggestionVerdict
    {
        return new SuggestionVerdict(SuggestionVerdict::CLOSE);
    }

    public function wait(WaitReason $reason): SuggestionVerdict
    {
        return new SuggestionVerdict(SuggestionVerdict::WAIT, $reason);
    }
}
