<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export\Factory;

use Hryvinskyi\CookieConsent\Api\Data\ExportFileInterface;
use Hryvinskyi\CookieConsent\Api\Data\ExportFileInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\Export\ExportFileFactoryInterface;

/**
 * Delegates to the generated factory of the export file contract
 */
class ExportFileFactoryAdapter implements ExportFileFactoryInterface
{
    /**
     * @param ExportFileInterfaceFactory $generated
     */
    public function __construct(private readonly ExportFileInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(string $path, string $fileName): ExportFileInterface
    {
        return $this->generated->create(['path' => $path, 'fileName' => $fileName]);
    }
}
