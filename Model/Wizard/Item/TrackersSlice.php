<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationListRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationStatus;
use Hryvinskyi\CookieConsent\Api\Data\TrackerEditorRowInterface;
use Hryvinskyi\CookieConsent\Api\KnownTrackersInterface;
use Hryvinskyi\CookieConsent\Api\ObservationListInterface;
use Hryvinskyi\CookieConsent\Api\ObservationListQueryFactoryInterface;
use Hryvinskyi\CookieConsent\Api\TrackerEditorListInterface;
use Hryvinskyi\CookieConsent\Model\Declaration\StoreProviderInterface;
use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;

/**
 * The trackers item's slice of the wizard's state: the trackers the shop declares, the known ones it does not, and
 * the names visitors' browsers met that nothing declares yet
 *
 * - `declared`: every declared tracker with its default texts, a phrase standing in where no default text is typed;
 *   `origin` is `built_in` for a tracker the platform cannot work without, otherwise how it reached the declaration
 *   (`hand`, `known`, `observed`); `locked` marks the trackers the tracker rules keep in the essential category;
 *   `followsLifetime` marks the shop's own consent cookie, whose retention follows the consent lifetime setting and
 *   is not edited.
 * - `known`: every catalogue entry no tracker declares, under its key (storage kind and pattern).
 * - `waiting`: the observations still waiting, newest first, at most WAITING_CAP of them, with the page path and the
 *   script host the first report carried (never a stored value) and the catalogue's suggestion when it has one;
 *   `waitingTotal` counts them all.
 *
 * Every phrase is worded for the admin user, in one translator pass.
 *
 * @phpstan-type DeclaredRow array{
 *     id: int,
 *     name: string,
 *     kind: string,
 *     provider: string,
 *     purpose: string,
 *     keptFor: string,
 *     category: string,
 *     origin: string,
 *     locked: bool,
 *     followsLifetime: bool
 * }
 * @phpstan-type KnownRow array{
 *     key: string,
 *     name: string,
 *     kind: string,
 *     provider: string,
 *     purpose: string,
 *     keptFor: string,
 *     category: string
 * }
 * @phpstan-type Suggestion array{category: string, purpose: string, provider: string, keptFor: string, pattern: string}
 * @phpstan-type WaitingRow array{
 *     id: int,
 *     name: string,
 *     kind: string,
 *     seenOn: string|null,
 *     initiator: string|null,
 *     suggestion: Suggestion|null
 * }
 * @phpstan-type Slice array{
 *     declared: list<DeclaredRow>,
 *     known: list<KnownRow>,
 *     waiting: list<WaitingRow>,
 *     waitingTotal: int
 * }
 */
class TrackersSlice
{
    /**
     * The most waiting names the slice carries
     */
    public const WAITING_CAP = 50;

    /**
     * The origin of a tracker the platform cannot work without
     */
    public const ORIGIN_BUILT_IN = 'built_in';

    private const DEFAULT_TEXTS = 0;

    /**
     * @param TrackerEditorListInterface $trackerList
     * @param KnownTrackersInterface $knownTrackers
     * @param KnownTrackerKeys $knownKeys
     * @param ObservationListInterface $observationList
     * @param ObservationListQueryFactoryInterface $queries
     * @param PhraseTranslatorInterface $translator
     * @param StoreProviderInterface $storeProvider
     */
    public function __construct(
        private readonly TrackerEditorListInterface $trackerList,
        private readonly KnownTrackersInterface $knownTrackers,
        private readonly KnownTrackerKeys $knownKeys,
        private readonly ObservationListInterface $observationList,
        private readonly ObservationListQueryFactoryInterface $queries,
        private readonly PhraseTranslatorInterface $translator,
        private readonly StoreProviderInterface $storeProvider
    ) {
    }

    /**
     * The slice as stored now
     *
     * @return Slice
     */
    public function state(): array
    {
        $declared = $this->trackerList->forStore(self::DEFAULT_TEXTS);
        $known = $this->distinct($this->knownTrackers->undeclared());
        $waiting = $this->observationList->list(
            $this->queries->create(ObservationStatus::Waiting, '', 0, self::WAITING_CAP)
        );
        $wording = $this->wording($declared, $known, $waiting->getRows());

        return [
            'declared' => array_map(
                fn (TrackerEditorRowInterface $row): array => $this->declaredRow($row, $wording),
                $declared
            ),
            'known' => array_map(
                fn (KnownTrackerInterface $entry): array => $this->knownRow($entry, $wording),
                $known
            ),
            'waiting' => array_map(
                fn (ObservationListRowInterface $row): array => $this->waitingRow($row, $wording),
                $waiting->getRows()
            ),
            'waitingTotal' => $waiting->getTotal(),
        ];
    }

    /**
     * The entries, one per key, the first of each
     *
     * @param list<KnownTrackerInterface> $entries
     * @return list<KnownTrackerInterface>
     */
    private function distinct(array $entries): array
    {
        $distinct = [];
        foreach ($entries as $entry) {
            $distinct[$this->knownKeys->keyOf($entry)] ??= $entry;
        }

        return array_values($distinct);
    }

    /**
     * Every phrase the slice shows, worded for the admin user
     *
     * @param list<TrackerEditorRowInterface> $declared
     * @param list<KnownTrackerInterface> $known
     * @param list<ObservationListRowInterface> $waiting
     * @return array<string, string>
     */
    private function wording(array $declared, array $known, array $waiting): array
    {
        $phrases = [];
        foreach ($declared as $row) {
            $phrases[] = $row->getPurposePhrase();
            $phrases[] = $row->getRetentionPhrase();
        }
        foreach ($known as $entry) {
            $phrases[] = $entry->getPurposePhrase();
            $phrases[] = $entry->getRetentionPhrase();
        }
        foreach ($waiting as $row) {
            $suggestion = $row->getCatalogueSuggestion();
            if ($suggestion !== null) {
                $phrases[] = $suggestion->getPurpose();
                $phrases[] = $suggestion->getRetention();
            }
        }
        $phrases = array_values(array_unique(array_filter($phrases, static fn (string $text): bool => $text !== '')));

        return $phrases === [] ? [] : $this->translator->inCurrentLocale($phrases);
    }

    /**
     * One declared tracker's row
     *
     * @param TrackerEditorRowInterface $row
     * @param array<string,string> $wording
     * @return DeclaredRow
     */
    private function declaredRow(TrackerEditorRowInterface $row, array $wording): array
    {
        $text = $row->getDefaultText();

        return [
            'id' => $row->getId(),
            'name' => $row->getPattern(),
            'kind' => $row->getStorageKind()->value,
            'provider' => $this->storeProvider->shown($row->getProvider(), self::DEFAULT_TEXTS),
            'purpose' => $this->typedOrWorded($text?->getPurpose() ?? '', $row->getPurposePhrase(), $wording),
            'keptFor' => $this->typedOrWorded($text?->getRetention() ?? '', $row->getRetentionPhrase(), $wording),
            'category' => $row->getCategoryCode(),
            'origin' => $row->isRequired() ? self::ORIGIN_BUILT_IN : $row->getSource(),
            'locked' => $row->isRequired(),
            'followsLifetime' => $row->retentionFollowsLifetime(),
        ];
    }

    /**
     * One known entry's row
     *
     * @param KnownTrackerInterface $entry
     * @param array<string,string> $wording
     * @return KnownRow
     */
    private function knownRow(KnownTrackerInterface $entry, array $wording): array
    {
        return [
            'key' => $this->knownKeys->keyOf($entry),
            'name' => $entry->getPattern(),
            'kind' => $entry->getStorageKind()->value,
            'provider' => $this->storeProvider->shown($entry->getProvider(), self::DEFAULT_TEXTS),
            'purpose' => $this->typedOrWorded('', $entry->getPurposePhrase(), $wording),
            'keptFor' => $this->typedOrWorded('', $entry->getRetentionPhrase(), $wording),
            'category' => $entry->getCategoryCode(),
        ];
    }

    /**
     * One waiting observation's row
     *
     * @param ObservationListRowInterface $row
     * @param array<string,string> $wording
     * @return WaitingRow
     */
    private function waitingRow(ObservationListRowInterface $row, array $wording): array
    {
        $observation = $row->getObservation();
        $suggestion = $row->getCatalogueSuggestion();

        return [
            'id' => $observation->getId(),
            'name' => $observation->getName(),
            'kind' => $observation->getStorageKind()->value,
            'seenOn' => $observation->getPath() === '' ? null : $observation->getPath(),
            'initiator' => $observation->getInitiator() === '' ? null : $observation->getInitiator(),
            'suggestion' => $suggestion === null ? null : [
                'category' => $suggestion->getCategoryCode(),
                'purpose' => $this->typedOrWorded('', $suggestion->getPurpose(), $wording),
                'provider' => $this->storeProvider->shown($suggestion->getProvider(), self::DEFAULT_TEXTS),
                'keptFor' => $this->typedOrWorded('', $suggestion->getRetention(), $wording),
                'pattern' => $suggestion->getPattern(),
            ],
        ];
    }

    /**
     * The typed text; else the phrase in the admin user's wording; else empty
     *
     * @param string $typed
     * @param string $phrase
     * @param array<string,string> $wording
     * @return string
     */
    private function typedOrWorded(string $typed, string $phrase, array $wording): string
    {
        if ($typed !== '') {
            return $typed;
        }

        return $phrase === '' ? '' : ($wording[$phrase] ?? $phrase);
    }
}
