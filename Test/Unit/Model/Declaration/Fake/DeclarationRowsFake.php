<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Declaration\Fake;

use Hryvinskyi\CookieConsent\Model\Declaration\DeclarationRowsInterface;

/**
 * The tracker rows a test lays out, each with its texts per store, and the stores they were read for
 */
class DeclarationRowsFake implements DeclarationRowsInterface
{
    /**
     * @var list<int>
     */
    public array $reads = [];

    /**
     * @var list<array{pattern: string, storage_kind: string, category_code: string, provider: string,
     *     provider_url: string, purpose_phrase: string, retention_phrase: string}>
     */
    private array $trackers = [];

    /**
     * @var array<int, array<int, array{0: string, 1: string}>> texts by tracker index, then store
     */
    private array $texts = [];

    /**
     * Lay out a tracker row; returns its index for texts
     */
    public function add(
        string $pattern,
        string $categoryCode,
        string $provider = '',
        string $purposePhrase = '',
        string $retentionPhrase = '',
        string $kind = 'cookie',
        string $providerUrl = ''
    ): int {
        $this->trackers[] = [
            'pattern' => $pattern,
            'storage_kind' => $kind,
            'category_code' => $categoryCode,
            'provider' => $provider,
            'provider_url' => $providerUrl,
            'purpose_phrase' => $purposePhrase,
            'retention_phrase' => $retentionPhrase,
        ];

        return count($this->trackers) - 1;
    }

    /**
     * Type a text of a tracker for a store, 0 for the default text
     */
    public function text(int $tracker, int $storeId, string $purpose, string $retention): self
    {
        $this->texts[$tracker][$storeId] = [$purpose, $retention];

        return $this;
    }

    public function forStore(int $storeId): array
    {
        $this->reads[] = $storeId;
        $rows = [];
        foreach ($this->trackers as $index => $tracker) {
            $store = $this->texts[$index][$storeId] ?? ['', ''];
            $default = $this->texts[$index][0] ?? ['', ''];
            $rows[] = $tracker + [
                'store_purpose' => $store[0],
                'store_retention' => $store[1],
                'default_purpose' => $default[0],
                'default_retention' => $default[1],
            ];
        }

        return $rows;
    }
}
