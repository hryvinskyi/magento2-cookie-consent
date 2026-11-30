<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Tracker\Fake;

use Hryvinskyi\CookieConsent\Api\Data\TrackerInterface;
use Hryvinskyi\CookieConsent\Model\Tracker\TrackerEditorRowsInterface;

/**
 * Editor rows the test lays out, with texts per store; the rows come back in the order they were added
 */
class TrackerEditorRowsFake implements TrackerEditorRowsInterface
{
    /**
     * @var list<int>
     */
    public array $reads = [];

    /**
     * @var list<array{tracker_id: int, pattern: string, storage_kind: string, category_code: string,
     *     provider: string, provider_url: string, is_required: bool, origin: string, confidence: float|null,
     *     is_reviewed: bool, source: string, created_at: int, purpose_phrase: string, retention_phrase: string}>
     */
    private array $trackers = [];

    /**
     * @var array<int, array<int, array{0: string, 1: string}>> texts by tracker id, then store
     */
    private array $texts = [];

    /**
     * Lay out a tracker
     */
    public function add(
        int $id,
        string $pattern,
        string $purposePhrase = '',
        bool $required = false,
        string $origin = TrackerInterface::ORIGIN_MANUAL,
        string $kind = 'cookie',
        string $source = TrackerInterface::SOURCE_HAND
    ): self {
        $this->trackers[] = [
            'tracker_id' => $id,
            'pattern' => $pattern,
            'storage_kind' => $kind,
            'category_code' => 'statistics',
            'provider' => 'Provider',
            'provider_url' => '',
            'is_required' => $required,
            'origin' => $origin,
            'confidence' => null,
            'is_reviewed' => true,
            'source' => $source,
            'created_at' => 1_700_000_000 + $id,
            'purpose_phrase' => $purposePhrase,
            'retention_phrase' => $purposePhrase === '' ? '' : 'Session',
        ];

        return $this;
    }

    /**
     * Type a text of a tracker for a store, 0 for the default text
     */
    public function text(int $id, int $storeId, string $purpose, string $retention = ''): self
    {
        $this->texts[$id][$storeId] = [$purpose, $retention];

        return $this;
    }

    public function forStore(int $storeId): array
    {
        $this->reads[] = $storeId;
        $rows = [];
        foreach ($this->trackers as $tracker) {
            $default = $this->texts[$tracker['tracker_id']][0] ?? null;
            $store = $storeId === 0 ? null : ($this->texts[$tracker['tracker_id']][$storeId] ?? null);
            $rows[] = $tracker + [
                'has_default_text' => $default !== null,
                'default_purpose' => $default[0] ?? '',
                'default_retention' => $default[1] ?? '',
                'has_store_text' => $store !== null,
                'store_purpose' => $store[0] ?? '',
                'store_retention' => $store[1] ?? '',
            ];
        }

        return $rows;
    }
}
