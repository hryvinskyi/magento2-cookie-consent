<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\Fake;

use Hryvinskyi\CookieConsent\Model\Runtime\SettingsDocumentInterface;

/**
 * The same document for every store, or the failure it was given
 */
class SettingsDocumentFake implements SettingsDocumentInterface
{
    public function __construct(
        private readonly string $document = '{"v":1}',
        private readonly ?\Exception $failure = null
    ) {
    }

    public function forStore(int $storeId): string
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->document;
    }
}
