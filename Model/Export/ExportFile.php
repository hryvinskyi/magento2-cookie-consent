<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

use Hryvinskyi\CookieConsent\Api\Data\ExportFileInterface;

/**
 * A complete export file: its absolute path and the name it is offered under
 */
class ExportFile implements ExportFileInterface
{
    /**
     * @param string $path
     * @param string $fileName
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly string $path,
        private readonly string $fileName
    ) {
        if ($path === '' || $fileName === '') {
            throw new \InvalidArgumentException('An export file has a path and a name.');
        }
    }

    /**
     * @inheritDoc
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * @inheritDoc
     */
    public function getFileName(): string
    {
        return $this->fileName;
    }
}
