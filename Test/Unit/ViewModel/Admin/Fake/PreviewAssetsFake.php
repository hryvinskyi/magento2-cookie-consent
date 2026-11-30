<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake;

use Hryvinskyi\CookieConsent\Model\Banner\Preview\PreviewAssetsInterface;

/**
 * Answers each file id as an address of an example static host
 */
class PreviewAssetsFake implements PreviewAssetsInterface
{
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
        return 'https://admin.example/static/' . str_replace('::', '/', $fileId) . '?a=1&b=<2>';
    }
}
