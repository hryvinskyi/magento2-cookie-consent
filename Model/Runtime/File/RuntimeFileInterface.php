<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\File;

use Magento\Framework\View\Asset\LocalInterface;

/**
 * The static view file that holds every declared part: its file id, and how the asset pipeline recognises it
 */
interface RuntimeFileInterface
{
    public const FILE_ID = 'Hryvinskyi_CookieConsent::js/runtime.js';

    /**
     * Whether a view asset is the runtime file, under its plain or its minified name
     *
     * @param LocalInterface $asset
     * @return bool
     */
    public function isAsset(LocalInterface $asset): bool;
}
