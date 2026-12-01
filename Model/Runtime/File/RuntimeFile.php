<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\File;

use Magento\Framework\View\Asset\LocalInterface;
use Magento\Framework\View\Asset\Minification;

/**
 * Recognises the runtime file by its module and its file path, with the minified sign the store may add removed
 *
 * An asset a page or a deployment creates reports the plain file path, and one created for a request of the
 * minified name reports the minified path; the platform's minification removes the sign exactly when it would have
 * added it.
 */
class RuntimeFile implements RuntimeFileInterface
{
    /**
     * @param Minification $minification
     */
    public function __construct(
        private readonly Minification $minification
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isAsset(LocalInterface $asset): bool
    {
        [$module, $filePath] = explode('::', self::FILE_ID, 2);

        return $asset->getModule() === $module
            && $this->minification->removeMinifiedSign((string) $asset->getFilePath()) === $filePath;
    }
}
