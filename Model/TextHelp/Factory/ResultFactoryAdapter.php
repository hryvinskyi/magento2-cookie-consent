<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\TextHelp\Factory;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpOutcome;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpResultInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpResultInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\TextHelpResultFactoryInterface;

/**
 * Delegates to the generated factory of the text-help result contract
 */
class ResultFactoryAdapter implements TextHelpResultFactoryInterface
{
    /**
     * @param TextHelpResultInterfaceFactory $generated
     */
    public function __construct(private readonly TextHelpResultInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function suggested(
        string $purpose,
        string $categoryCode = '',
        string $provider = '',
        string $providerUrl = '',
        string $retention = ''
    ): TextHelpResultInterface {
        return $this->generated->create([
            'outcome' => TextHelpOutcome::Answered,
            'text' => $purpose,
            'categoryCode' => $categoryCode,
            'provider' => $provider,
            'providerUrl' => $providerUrl,
            'retention' => $retention,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function translated(string $text): TextHelpResultInterface
    {
        return $this->generated->create(['outcome' => TextHelpOutcome::Answered, 'text' => $text]);
    }

    /**
     * @inheritDoc
     */
    public function unanswered(TextHelpOutcome $outcome, string $reason = ''): TextHelpResultInterface
    {
        if ($outcome->isAnswered()) {
            throw new \InvalidArgumentException('An unanswered text-help result needs a reason code, not "answered".');
        }

        return $this->generated->create(['outcome' => $outcome, 'reason' => $reason]);
    }
}
