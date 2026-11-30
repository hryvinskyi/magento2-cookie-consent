<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\ViewModel\Admin\Fake;

use Hryvinskyi\AdminUi\Api\Page\ModuleScriptInterface;

/**
 * Renders a marker naming the entry, and notes each call
 */
class ModuleScriptFake implements ModuleScriptInterface
{
    /**
     * @var list<array{0: string, 1: array<string, string>}>
     */
    public array $calls = [];

    public function render(string $entryFileId, array $imports): string
    {
        $this->calls[] = [$entryFileId, $imports];

        return '<script type="module" data-entry="' . $entryFileId . '"></script>';
    }
}
