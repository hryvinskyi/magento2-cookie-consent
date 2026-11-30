<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake;

use Hryvinskyi\CookieConsent\Api\Data\ExportFileInterface;
use Hryvinskyi\CookieConsent\Model\Export\ExportFile;
use Hryvinskyi\CookieConsent\Model\Export\ExportFileFactoryInterface;

/**
 * Builds the real export file, as the container's factory would
 */
class ExportFileFactoryFake implements ExportFileFactoryInterface
{
    public function create(string $path, string $fileName): ExportFileInterface
    {
        return new ExportFile($path, $fileName);
    }
}
