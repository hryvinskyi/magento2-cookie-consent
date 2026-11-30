<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp\Fake;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpOutcome;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpResultInterface;
use Hryvinskyi\CookieConsent\Api\TextHelpResultFactoryInterface;
use Hryvinskyi\CookieConsent\Model\TextHelp\Result;

/**
 * Builds the module's own result values, as the container's factory does
 */
class TextHelpResultFactoryFake implements TextHelpResultFactoryInterface
{
    public function suggested(
        string $purpose,
        string $categoryCode = '',
        string $provider = '',
        string $providerUrl = '',
        string $retention = ''
    ): TextHelpResultInterface {
        return new Result(TextHelpOutcome::Answered, $purpose, $categoryCode, $provider, $providerUrl, $retention);
    }

    public function translated(string $text): TextHelpResultInterface
    {
        return new Result(TextHelpOutcome::Answered, $text);
    }

    public function unanswered(TextHelpOutcome $outcome, string $reason = ''): TextHelpResultInterface
    {
        if ($outcome->isAnswered()) {
            throw new \InvalidArgumentException('Not a reason code.');
        }

        return new Result($outcome, reason: $reason);
    }
}
