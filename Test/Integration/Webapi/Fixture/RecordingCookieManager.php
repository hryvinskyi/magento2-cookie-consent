<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Webapi\Fixture;

use Magento\TestFramework\CookieManager;

/**
 * The test framework's cookie manager, which keeps every cookie it is asked to send with the attributes it would
 * send it with
 *
 * Everything up to the header — the cookie scope merging its defaults into the metadata, the name and size checks —
 * is the platform's own; only the header itself is replaced, by a record of the name, value and metadata.
 */
class RecordingCookieManager extends CookieManager
{
    /**
     * @var list<array{name: string, value: string, metadata: array<mixed>}>
     */
    public array $sent = [];

    /**
     * @param string $name
     * @param string $value
     * @param array<mixed> $metadataArray
     * @return void
     */
    protected function setCookie($name, $value, array $metadataArray)
    {
        $this->sent[] = ['name' => (string) $name, 'value' => (string) $value, 'metadata' => $metadataArray];
        parent::setCookie($name, $value, $metadataArray);
    }
}
