<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Activity;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\ConsentSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Config\TestModeSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Request\TestModeRequestInterface;

/**
 * Answers from the store's setting, the global test mode setting and what the request says about test mode
 *
 * Test mode is read before the request: with it off, nothing of the request is read, so the parameter and the
 * marker cost a live store nothing. `consent_test=0` wins over the marker, so the request that leaves test mode is
 * already an ordinary one.
 */
class ConsentActivity implements ConsentActivityInterface
{
    /**
     * @param ConsentSettingsInterface $settings
     * @param TestModeSettingsInterface $testMode
     * @param TestModeRequestInterface $request
     */
    public function __construct(
        private readonly ConsentSettingsInterface $settings,
        private readonly TestModeSettingsInterface $testMode,
        private readonly TestModeRequestInterface $request
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isActive(int $storeId): bool
    {
        return $this->settings->isEnabled($storeId) || $this->isTestRequest();
    }

    /**
     * @inheritDoc
     */
    public function isTestRequest(): bool
    {
        if (!$this->testMode->isOn()) {
            return false;
        }
        if ($this->request->asksToEnter()) {
            return true;
        }

        return !$this->request->asksToLeave() && $this->request->carriesMarker();
    }

    /**
     * @inheritDoc
     */
    public function isServed(int $storeId): bool
    {
        return $this->settings->isEnabled($storeId) || $this->testMode->isOn();
    }
}
