<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

/**
 * The export files on the server, each under a random name that says nothing about what it holds
 *
 * A name is 32 lower-case hexadecimal characters and `.csv`; any other name is refused, so a name read back from
 * anywhere never reaches outside the export directory.
 */
interface ExportFilesInterface
{
    /**
     * Create an empty file under a new random name, readable by nobody but the platform
     *
     * @return string its name
     */
    public function create(): string;

    /**
     * Add bytes at the end of a file
     *
     * @param string $name
     * @param string $bytes
     * @return void
     */
    public function append(string $name, string $bytes): void;

    /**
     * Delete a file; a file that is gone already is fine
     *
     * @param string $name
     * @return void
     */
    public function delete(string $name): void;

    /**
     * Whether a file exists
     *
     * @param string $name
     * @return bool
     */
    public function exists(string $name): bool;

    /**
     * The file's absolute path on the server
     *
     * @param string $name
     * @return string
     */
    public function path(string $name): string;

    /**
     * The name of every export file there is
     *
     * @return list<string>
     */
    public function names(): array;

    /**
     * When a file was last written, in unix seconds
     *
     * @param string $name
     * @return int
     */
    public function modifiedAt(string $name): int;
}
