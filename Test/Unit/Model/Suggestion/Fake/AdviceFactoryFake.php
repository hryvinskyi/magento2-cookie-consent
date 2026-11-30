<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Suggestion\Fake;

use Hryvinskyi\CookieConsent\Api\AdviceFactoryInterface;
use Hryvinskyi\CookieConsent\Api\Data\AdviceInterface;
use Hryvinskyi\CookieConsent\Api\Data\AdviceOutcome;
use Hryvinskyi\CookieConsent\Api\Data\SuggestionInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\Advice;

/**
 * Builds the real advice, as the container's factory would
 */
class AdviceFactoryFake implements AdviceFactoryInterface
{
    public function suggested(SuggestionInterface $suggestion): AdviceInterface
    {
        return new Advice(AdviceOutcome::Suggested, $suggestion);
    }

    public function nothing(): AdviceInterface
    {
        return new Advice(AdviceOutcome::Nothing);
    }

    public function unavailable(): AdviceInterface
    {
        return new Advice(AdviceOutcome::Unavailable);
    }
}
