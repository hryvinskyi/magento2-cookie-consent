<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;

/**
 * Answers as the port does, from a settings fake's per-store switch, a test mode switch and a test request switch
 *
 * The settings fake counts its reads, so a test that holds it still sees how often the store's setting was asked.
 */
class ConsentActivityFake implements ConsentActivityInterface
{
    /**
     * Each call: the method and the store it was asked for, null for isTestRequest()
     *
     * @var list<array{0: string, 1: int|null}>
     */
    public array $calls = [];

    public function __construct(
        public ConsentSettingsFake $settings = new ConsentSettingsFake(),
        public bool $testMode = false,
        public bool $testRequest = false
    ) {
    }

    public function isActive(int $storeId): bool
    {
        $this->calls[] = ['isActive', $storeId];

        return $this->settings->isEnabled($storeId) || ($this->testMode && $this->testRequest);
    }

    public function isTestRequest(): bool
    {
        $this->calls[] = ['isTestRequest', null];

        return $this->testMode && $this->testRequest;
    }

    public function isServed(int $storeId): bool
    {
        $this->calls[] = ['isServed', $storeId];

        return $this->settings->isEnabled($storeId) || $this->testMode;
    }
}
