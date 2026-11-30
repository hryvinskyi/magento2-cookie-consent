<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\DeclarationTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\StorageKind;

/**
 * A tracker of a declaration, holding its wording as resolved for one store
 */
class DeclarationTracker implements DeclarationTrackerInterface
{
    /**
     * @param string $pattern
     * @param StorageKind $storageKind
     * @param string $provider
     * @param string $providerUrl
     * @param string $purpose
     * @param string $retention
     */
    public function __construct(
        private readonly string $pattern,
        private readonly StorageKind $storageKind,
        private readonly string $provider,
        private readonly string $providerUrl,
        private readonly string $purpose,
        private readonly string $retention
    ) {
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
    public function getStorageKind(): StorageKind
    {
        return $this->storageKind;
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
}
