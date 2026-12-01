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
 *
 * It records every file id it was asked for and the design each was asked with.
 */
class PartSourceFake implements PartSourceInterface
{
    /**
     * @var list<string>
     */
    public array $reads = [];

    /**
     * @var list<array{area:string,theme?:string,locale?:string}>
     */
    public array $designs = [];

    /**
     * @param array<string, string> $files
     */
    public function __construct(public array $files = [])
    {
    }

    public function read(string $fileId, array $design): string
    {
        $this->reads[] = $fileId;
        $this->designs[] = $design;

        return $this->files[$fileId] ?? '';
    }
}
