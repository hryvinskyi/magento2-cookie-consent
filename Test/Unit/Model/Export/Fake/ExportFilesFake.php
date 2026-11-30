<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export\Fake;

use Hryvinskyi\CookieConsent\Model\Export\ExportFilesInterface;

/**
 * The export files in memory: their content by name, when each was last written, and every name deleted
 */
class ExportFilesFake implements ExportFilesInterface
{
    /**
     * @var array<string, string>
     */
    public array $files = [];

    /**
     * @var array<string, int>
     */
    public array $modified = [];

    /**
     * @var list<string>
     */
    public array $deleted = [];

    /**
     * @var int
     */
    private int $created = 0;

    public function __construct(public int $now = 1794657600)
    {
    }

    public function create(): string
    {
        $name = sprintf('%032x.csv', ++$this->created);
        $this->files[$name] = '';
        $this->modified[$name] = $this->now;

        return $name;
    }

    public function append(string $name, string $bytes): void
    {
        if (!isset($this->files[$name])) {
            throw new \RuntimeException('The export file to add to is gone.');
        }
        $this->files[$name] .= $bytes;
        $this->modified[$name] = $this->now;
    }

    public function delete(string $name): void
    {
        unset($this->files[$name], $this->modified[$name]);
        $this->deleted[] = $name;
    }

    public function exists(string $name): bool
    {
        return isset($this->files[$name]);
    }

    public function path(string $name): string
    {
        return '/var/www/html/var/hryvinskyi_cookie_consent/exports/' . $name;
    }

    public function names(): array
    {
        return array_keys($this->files);
    }

    public function modifiedAt(string $name): int
    {
        return $this->modified[$name] ?? 0;
    }
}
