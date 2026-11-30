<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Model\Banner\Preview\PreviewAssetsInterface;

/**
 * Answers each file id as the address the fixture's admin serves it under
 */
class PreviewAddressesFake implements PreviewAssetsInterface
{
    public const BASE = 'https://admin.test/static/version1/adminhtml/Magento/backend/en_US/';

    public function addresses(): array
    {
        return [
            'host' => $this->address(self::HOST),
            'banner' => $this->address(self::BANNER),
            'trigger' => $this->address(self::TRIGGER),
            'styles' => $this->address(self::STYLES),
        ];
    }

    public function address(string $fileId): string
    {
        return self::BASE . str_replace('::', '/', $fileId);
    }
}
