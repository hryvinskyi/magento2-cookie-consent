<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * A complete export file a person may fetch: where it lies on the server and the name it is offered under
 *
 * The path lies inside the platform's `var` directory, never under the web root; it is handed to whoever streams
 * the file and is never shown to anyone.
 *
 * @api
 */
interface ExportFileInterface
{
    /**
     * The file's absolute path on the server
     *
     * @return string
     */
    public function getPath(): string;

    /**
     * The name the file is offered under
     *
     * @return string
     */
    public function getFileName(): string;
}
