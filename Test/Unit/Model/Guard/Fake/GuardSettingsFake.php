<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Guard\Fake;

use Hryvinskyi\CookieConsent\Api\Data\GuardMode;
use Hryvinskyi\CookieConsent\Api\Data\PolicyInterface;
use Hryvinskyi\CookieConsent\Model\Config\GuardSettingsInterface;

/**
 * Guard settings that are the same for every store: the mode, and the category an undeclared name is treated as —
 * a fixed code, or with none the policy's last category, as the real reader resolves it without a setting
 */
class GuardSettingsFake implements GuardSettingsInterface
{
    /**
     * The stores whose mode was read, in order
     *
     * @var list<int>
     */
    public array $modeReads = [];

    public function __construct(public GuardMode $mode = GuardMode::Strict, public ?string $unknown = null)
    {
    }

    public function getMode(int $storeId): GuardMode
    {
        $this->modeReads[] = $storeId;

        return $this->mode;
    }

    public function getUnknownCategory(int $storeId, PolicyInterface $policy): string
    {
        if ($this->unknown !== null) {
            return $this->unknown;
        }
        $codes = $policy->getCodes();

        return $codes[count($codes) - 1] ?? $policy->getEssentialCode();
    }
}
