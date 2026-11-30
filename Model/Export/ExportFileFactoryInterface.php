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
 * Creates the export files handed out for fetching
 */
interface ExportFileFactoryInterface
{
    /**
     * A complete export file
     *
     * @param string $path absolute
     * @param string $fileName the name it is offered under
     * @return ExportFileInterface
     */
    public function create(string $path, string $fileName): ExportFileInterface;
}
