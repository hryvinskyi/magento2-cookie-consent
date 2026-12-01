<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\ThemeAssets\Api\AssetRendererInterface;
use Psr\Log\LoggerInterface;

/**
 * Reads a runtime file through the theme-assets content reader, which follows the view-file fallback: a theme
 * that overrides a part file is read in its place
 *
 * The reader answers an empty string for a file it cannot read; a file id it cannot even resolve is logged and
 * read as empty in the same way.
 */
class ThemePartSource implements PartSourceInterface
{
    /**
     * @param AssetRendererInterface $assets
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly AssetRendererInterface $assets,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function read(string $fileId, array $design): string
    {
        try {
            return $this->assets->getContent($fileId, $design);
        } catch (\Exception $e) {
            $this->logger->error(
                'The consent runtime file "' . $fileId . '" cannot be resolved.',
                ['exception' => $e]
            );

            return '';
        }
    }
}
