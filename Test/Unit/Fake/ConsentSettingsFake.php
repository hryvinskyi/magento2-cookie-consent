<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Fake;

use Hryvinskyi\CookieConsent\Api\ConsentSettingsInterface;
use Hryvinskyi\CookieConsent\Api\GrantedBeforeDecisionSettingsInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentModel;

/**
 * Settings that are the same for every store, and the number of times each was read
 */
class ConsentSettingsFake implements ConsentSettingsInterface, GrantedBeforeDecisionSettingsInterface
{
    /**
     * @var int
     */
    public int $reads = 0;

    /**
     * Stores where the module is off whatever $enabled says
     *
     * @var list<int>
     */
    public array $disabledStores = [];

    public function __construct(
        public bool $enabled = true,
        public ConsentModel $model = ConsentModel::OptIn,
        public int $lifetime = 31536000,
        public bool $privacySignal = true,
        public bool $reloadOnWithdraw = true,
        /** @var list<string> */
        public array $grantedBeforeDecision = []
    ) {
    }

    public function isEnabled(int $storeId): bool
    {
        ++$this->reads;

        return $this->enabled && !in_array($storeId, $this->disabledStores, true);
    }

    public function getModel(int $storeId): ConsentModel
    {
        ++$this->reads;

        return $this->model;
    }

    public function getGrantedBeforeDecision(int $storeId): array
    {
        ++$this->reads;

        return $this->grantedBeforeDecision;
    }

    public function getLifetime(int $storeId): int
    {
        ++$this->reads;

        return $this->lifetime;
    }

    public function appliesPrivacySignal(int $storeId): bool
    {
        ++$this->reads;

        return $this->privacySignal;
    }

    public function reloadsOnWithdraw(int $storeId): bool
    {
        ++$this->reads;

        return $this->reloadOnWithdraw;
    }
}
