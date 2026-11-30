<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake;

use Hryvinskyi\CookieConsent\Model\Runtime\PartSourceInterface;

/**
 * File contents by file id; a file it does not hold reads as empty, as the theme-assets reader answers
 */
class PartSourceFake implements PartSourceInterface
{
    /**
     * @var list<string>
     */
    public array $reads = [];

    /**
     * @param array<string, string> $files
     */
    public function __construct(public array $files = [])
    {
    }

    public function read(string $fileId): string
    {
        $this->reads[] = $fileId;

        return $this->files[$fileId] ?? '';
    }
}
