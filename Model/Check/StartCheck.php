<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Hryvinskyi\CookieConsent\Api\ConsentSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Config\TestModeSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Request\TestModeRequestInterface;
use Psr\Clock\ClockInterface;

/**
 * Creates a run with the store's pages, consent model, signal setting and settings fingerprint as they are now
 *
 * Test mode must be on: without it the test window would be an ordinary visit, with no banner where the store has it
 * switched off and no test record.
 */
class StartCheck implements StartCheckInterface
{
    /**
     * @param StorefrontInterface $storefront
     * @param TestModeSettingsInterface $testMode
     * @param ConsentSettingsInterface $settings
     * @param CheckPages $pages
     * @param CheckTokenInterface $token
     * @param CheckFingerprintInterface $fingerprint
     * @param CheckRunFactoryInterface $runFactory
     * @param CheckRunStoreInterface $runs
     * @param CheckStatusView $view
     * @param ClockInterface $clock
     */
    public function __construct(
        private readonly StorefrontInterface $storefront,
        private readonly TestModeSettingsInterface $testMode,
        private readonly ConsentSettingsInterface $settings,
        private readonly CheckPages $pages,
        private readonly CheckTokenInterface $token,
        private readonly CheckFingerprintInterface $fingerprint,
        private readonly CheckRunFactoryInterface $runFactory,
        private readonly CheckRunStoreInterface $runs,
        private readonly CheckStatusView $view,
        private readonly ClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function start(int $storeId, int $adminUserId): array
    {
        if (!$this->storefront->exists($storeId)) {
            throw new CheckRefusedException(CheckRefusedException::UNKNOWN_STORE);
        }
        if (!$this->testMode->isOn()) {
            throw new CheckRefusedException(CheckRefusedException::TEST_MODE_OFF);
        }
        $now = $this->clock->now()->getTimestamp();
        $token = $this->token->issue();
        $run = $this->runs->add($this->runFactory->start(
            $storeId,
            $adminUserId,
            $this->token->hash($token),
            $this->fingerprint->of($storeId),
            $this->settings->getModel($storeId)->value,
            $this->settings->appliesPrivacySignal($storeId),
            $this->pages->forStore($storeId),
            $now
        ), $now);
        $address = $this->storefront->reach(
            $storeId,
            $this->storefront->secureBase($storeId)
                . '?' . TestModeRequestInterface::PARAM . '=' . TestModeRequestInterface::ENTER
        ) . '#' . self::FRAGMENT . '=' . $token;

        return ['address' => $address, 'run' => $this->view->present($run, $now)];
    }
}
