<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\TextHelp;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpOutcome;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpResultInterface;

/**
 * What one request for text help answered: texts exactly when answered, a reason only when not
 *
 * An answered result may hold an empty text; whether it can be used is the core's cleaning's to decide.
 */
class Result implements TextHelpResultInterface
{
    /**
     * @param TextHelpOutcome $outcome
     * @param string $text
     * @param string $categoryCode
     * @param string $provider
     * @param string $providerUrl
     * @param string $retention
     * @param string $reason
     * @throws \InvalidArgumentException an answered result with a reason, or an unanswered one with a text
     */
    public function __construct(
        private readonly TextHelpOutcome $outcome,
        private readonly string $text = '',
        private readonly string $categoryCode = '',
        private readonly string $provider = '',
        private readonly string $providerUrl = '',
        private readonly string $retention = '',
        private readonly string $reason = ''
    ) {
        if ($outcome->isAnswered() && $reason !== '') {
            throw new \InvalidArgumentException('An answered text-help result carries no reason.');
        }
        if (!$outcome->isAnswered() && $text . $categoryCode . $provider . $providerUrl . $retention !== '') {
            throw new \InvalidArgumentException(
                'A text-help result that is "' . $outcome->value . '" carries no text.'
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function getOutcome(): TextHelpOutcome
    {
        return $this->outcome;
    }

    /**
     * @inheritDoc
     */
    public function getText(): string
    {
        return $this->text;
    }

    /**
     * @inheritDoc
     */
    public function getCategoryCode(): string
    {
        return $this->categoryCode;
    }

    /**
     * @inheritDoc
     */
    public function getProvider(): string
    {
        return $this->provider;
    }

    /**
     * @inheritDoc
     */
    public function getProviderUrl(): string
    {
        return $this->providerUrl;
    }

    /**
     * @inheritDoc
     */
    public function getRetention(): string
    {
        return $this->retention;
    }

    /**
     * @inheritDoc
     */
    public function getReason(): string
    {
        return $this->reason;
    }
}
