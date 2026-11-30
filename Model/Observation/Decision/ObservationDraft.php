<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Observation\Decision;

use Hryvinskyi\CookieConsent\Api\Data\ObservationDraftInterface;

/**
 * What a person filled in to declare an observation, as they filled it in
 */
class ObservationDraft implements ObservationDraftInterface
{
    /**
     * @param string $categoryCode
     * @param string $pattern
     * @param string $provider
     * @param string $providerUrl
     * @param string $purpose
     * @param string $retention
     * @param bool $holdBackHost
     */
    public function __construct(
        private readonly string $categoryCode,
        private readonly string $pattern = '',
        private readonly string $provider = '',
        private readonly string $providerUrl = '',
        private readonly string $purpose = '',
        private readonly string $retention = '',
        private readonly bool $holdBackHost = false
    ) {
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
    public function getPattern(): string
    {
        return $this->pattern;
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
    public function getPurpose(): string
    {
        return $this->purpose;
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
    public function holdsBackHost(): bool
    {
        return $this->holdBackHost;
    }
}
