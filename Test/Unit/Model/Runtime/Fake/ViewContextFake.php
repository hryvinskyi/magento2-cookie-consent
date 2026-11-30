<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake;

use Hryvinskyi\CookieConsent\Model\Runtime\ViewContextInterface;

/**
 * A fixed deployment mode, design and static-content version
 */
class ViewContextFake implements ViewContextInterface
{
    public function __construct(
        public bool $developerMode = false,
        public string $theme = 'frontend/Magento/luma',
        public string $version = '1794528000'
    ) {
    }

    public function isDeveloperMode(): bool
    {
        return $this->developerMode;
    }

    public function getTheme(): string
    {
        return $this->theme;
    }

    public function getStaticVersion(): string
    {
        return $this->version;
    }
}
