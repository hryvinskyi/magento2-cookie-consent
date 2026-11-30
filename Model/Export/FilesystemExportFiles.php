<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Export;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;

/**
 * Keeps export files in `var/hryvinskyi_cookie_consent/exports` through the platform's filesystem
 *
 * The directory lies outside the web root. It and every file in it are made readable and writable by the owner and
 * the group only — the web server and the cron process share the group in the platform's recommended set-up, and the
 * admin who fetches or cancels an export reaches the file through the web server — and by nobody else.
 */
class FilesystemExportFiles implements ExportFilesInterface
{
    public const DIRECTORY = 'hryvinskyi_cookie_consent/exports';

    private const NAME_PATTERN = '/^[0-9a-f]{32}\.csv$/D';
    private const DIRECTORY_PERMISSIONS = 0770;
    private const FILE_PERMISSIONS = 0660;
    private const NAME_BYTES = 16;

    /**
     * @param Filesystem $filesystem
     */
    public function __construct(private readonly Filesystem $filesystem)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(): string
    {
        $directory = $this->directory();
        if (!$directory->isExist(self::DIRECTORY)) {
            $directory->create(self::DIRECTORY);
            $directory->changePermissions(self::DIRECTORY, self::DIRECTORY_PERMISSIONS);
        }
        $name = bin2hex(random_bytes(self::NAME_BYTES)) . '.csv';
        $path = $this->relative($name);
        if ($directory->isExist($path)) {
            throw new \RuntimeException('A new export file name is taken already.');
        }
        $directory->writeFile($path, '', 'x');
        $directory->changePermissions($path, self::FILE_PERMISSIONS);

        return $name;
    }

    /**
     * @inheritDoc
     */
    public function append(string $name, string $bytes): void
    {
        $directory = $this->directory();
        $path = $this->relative($name);
        // Appending would create a file that is gone, without the permissions `create()` gives one.
        if (!$directory->isFile($path)) {
            throw new \RuntimeException('The export file to add to is gone.');
        }
        $directory->writeFile($path, $bytes, 'a');
    }

    /**
     * @inheritDoc
     */
    public function delete(string $name): void
    {
        $directory = $this->directory();
        $path = $this->relative($name);
        if ($directory->isExist($path)) {
            $directory->delete($path);
        }
    }

    /**
     * @inheritDoc
     */
    public function exists(string $name): bool
    {
        return $this->directory()->isFile($this->relative($name));
    }

    /**
     * @inheritDoc
     */
    public function path(string $name): string
    {
        return $this->directory()->getAbsolutePath($this->relative($name));
    }

    /**
     * @inheritDoc
     */
    public function names(): array
    {
        $directory = $this->directory();
        if (!$directory->isDirectory(self::DIRECTORY)) {
            return [];
        }
        $names = [];
        foreach ($directory->read(self::DIRECTORY) as $path) {
            $name = is_string($path) ? substr($path, strlen(self::DIRECTORY) + 1) : '';
            if (preg_match(self::NAME_PATTERN, $name) === 1) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * @inheritDoc
     */
    public function modifiedAt(string $name): int
    {
        $modified = $this->directory()->stat($this->relative($name))['mtime'] ?? null;

        return is_numeric($modified) ? (int) $modified : 0;
    }

    /**
     * The path of a file inside the `var` directory, once its name is known to be an export file's
     *
     * @param string $name
     * @return string
     * @throws \InvalidArgumentException when the name is not an export file's
     */
    private function relative(string $name): string
    {
        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            throw new \InvalidArgumentException('An export file name is 32 hexadecimal characters and ".csv".');
        }

        return self::DIRECTORY . '/' . $name;
    }

    /**
     * The `var` directory, writable
     *
     * @return WriteInterface
     */
    private function directory(): WriteInterface
    {
        return $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);
    }
}
