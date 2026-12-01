<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Api\Data\TrackerEditorRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerTextInterface;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreProviderInterface;

/**
 * The trackers as the Declaration page's island reads them, one plain row each, in the order given
 *
 * A row is `{"id", "pattern", "kind", "category", "provider", "providerUrl", "required", "source", "createdAt" (ISO
 * 8601, UTC), "defaultText", "storeText", "fallback", "reference", "ownText", "needsText", "change",
 * "followsLifetime"}`. A text is `{"purpose", "retention"}`, or null when none is typed. `fallback` is what the scope
 * shows where its own text leaves a field empty: the default text, else the source phrase as the scope's storefront
 * words it. `reference` is what the default texts show, field by field: the default text, else the source phrase
 * itself; a store view's text is written beside it and translated from it, so a tracker worded by its source phrase
 * alone still has a text to translate. A tracker the store sets has the name the store goes by in the scope as its
 * `provider`, as the storefront shows it. `change` is `added`, `edited` or null. Texts are plain text: the island
 * renders them as text.
 *
 * @phpstan-type Text array{purpose: string, retention: string}
 * @phpstan-type Row array{id: int, pattern: string, kind: string, category: string, provider: string,
 *     providerUrl: string, required: bool, source: string, createdAt: string, defaultText: Text|null,
 *     storeText: Text|null, fallback: Text, reference: Text, ownText: bool, needsText: bool, change: string|null,
 *     followsLifetime: bool}
 */
class TrackerRowsPresenter
{
    private const UTC_ISO_8601 = 'Y-m-d\TH:i:s\Z';

    /**
     * @param StoreProviderInterface $storeProvider
     */
    public function __construct(private readonly StoreProviderInterface $storeProvider)
    {
    }

    /**
     * The rows
     *
     * @param list<TrackerEditorRowInterface> $rows
     * @param array<string,string> $wording each source phrase as the scope's storefront words it; empty for the
     *     default texts, which show the phrase itself
     * @param int $storeId the scope: a store view, or 0 for the default texts
     * @return list<Row>
     */
    public function present(array $rows, array $wording, int $storeId): array
    {
        return array_map(
            fn (TrackerEditorRowInterface $row): array => [
                'id' => $row->getId(),
                'pattern' => $row->getPattern(),
                'kind' => $row->getStorageKind()->value,
                'category' => $row->getCategoryCode(),
                'provider' => $this->storeProvider->shown($row->getProvider(), $storeId),
                'providerUrl' => $row->getProviderUrl(),
                'required' => $row->isRequired(),
                'source' => $row->getSource(),
                'createdAt' => $row->getCreatedAt()->format(self::UTC_ISO_8601),
                'defaultText' => $this->text($row->getDefaultText()),
                'storeText' => $this->text($row->getStoreText()),
                'fallback' => [
                    'purpose' => $this->fallback(
                        $row->getDefaultText()?->getPurpose(),
                        $row->getPurposePhrase(),
                        $wording
                    ),
                    'retention' => $this->fallback(
                        $row->getDefaultText()?->getRetention(),
                        $row->getRetentionPhrase(),
                        $wording
                    ),
                ],
                'reference' => [
                    'purpose' => $this->fallback($row->getDefaultText()?->getPurpose(), $row->getPurposePhrase(), []),
                    'retention' => $this->fallback(
                        $row->getDefaultText()?->getRetention(),
                        $row->getRetentionPhrase(),
                        []
                    ),
                ],
                'ownText' => $row->hasOwnText(),
                'needsText' => $row->needsText(),
                'change' => $row->getChange()?->value,
                'followsLifetime' => $row->retentionFollowsLifetime(),
            ],
            $rows
        );
    }

    /**
     * A typed text, or null for none
     *
     * @param TrackerTextInterface|null $text
     * @return Text|null
     */
    private function text(?TrackerTextInterface $text): ?array
    {
        return $text === null ? null : ['purpose' => $text->getPurpose(), 'retention' => $text->getRetention()];
    }

    /**
     * What a field shows where the scope's own text leaves it empty
     *
     * @param string|null $default the typed default text's field
     * @param string $phrase the untranslated source phrase
     * @param array<string,string> $wording
     * @return string
     */
    private function fallback(?string $default, string $phrase, array $wording): string
    {
        if ($default !== null && $default !== '') {
            return $default;
        }

        return $phrase === '' ? '' : ($wording[$phrase] ?? $phrase);
    }
}
