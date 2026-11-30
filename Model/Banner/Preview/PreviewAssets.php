<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Banner\Preview;

use Magento\Framework\View\Asset\Repository;

/**
 * Resolves the preview's files through the platform's asset repository, so each address carries the static content
 * version and, when scripts are minified, the minified file's name
 */
class PreviewAssets implements PreviewAssetsInterface
{
    /**
     * @param Repository $assets
     */
    public function __construct(private readonly Repository $assets)
    {
    }

    /**
     * @inheritDoc
     */
    public function addresses(): array
    {
        return [
            'host' => $this->address(self::HOST),
            'banner' => $this->address(self::BANNER),
            'trigger' => $this->address(self::TRIGGER),
            'styles' => $this->address(self::STYLES),
        ];
    }

    /**
     * @inheritDoc
     */
    public function address(string $fileId): string
    {
        return $this->assets->getUrl($fileId);
    }
}
