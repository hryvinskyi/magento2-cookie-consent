<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\Api\ConsentSettingsInterface;
use Hryvinskyi\CookieConsent\Api\Data\TrackerChangeKind;
use Hryvinskyi\CookieConsent\Api\DeclarationChangesInterface;
use Hryvinskyi\CookieConsent\Api\TrackerEditorListInterface;
use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;

/**
 * The trackers of one scope as the Declaration page reads them, with what changed since the revision visitors last
 * agreed to: `{"trackers": [row], "changes": {"revision", "added", "edited", "removed", "since"}, "lifetimeDays"}`
 *
 * `since` is when the first of the changes happened, as ISO 8601 in UTC, or null when nothing changed.
 * `lifetimeDays` is how long a visitor's choice lasts: the "kept for" of the shop's own consent cookie.
 *
 * @phpstan-import-type Row from TrackerRowsPresenter
 * @phpstan-type Changes array{revision: int, added: int, edited: int, removed: int, since: string|null}
 * @phpstan-type Listing array{trackers: list<Row>, changes: Changes, lifetimeDays: int}
 */
class TrackerListing
{
    private const DEFAULT_STORE_ID = 0;
    private const SECONDS_PER_DAY = 86400;
    private const UTC_ISO_8601 = 'Y-m-d\TH:i:s\Z';

    /**
     * @param TrackerEditorListInterface $editorList
     * @param TrackerRowsPresenter $rowsPresenter
     * @param DeclarationChangesInterface $changes
     * @param PhraseTranslatorInterface $translator
     * @param ConsentSettingsInterface $consentSettings
     */
    public function __construct(
        private readonly TrackerEditorListInterface $editorList,
        private readonly TrackerRowsPresenter $rowsPresenter,
        private readonly DeclarationChangesInterface $changes,
        private readonly PhraseTranslatorInterface $translator,
        private readonly ConsentSettingsInterface $consentSettings
    ) {
    }

    /**
     * The trackers as the scope lists them now, and what changed
     *
     * @param int $storeId a store view, or 0 for the default texts
     * @return Listing
     */
    public function of(int $storeId): array
    {
        $rows = $this->editorList->forStore($storeId);
        $phrases = [];
        if ($storeId !== self::DEFAULT_STORE_ID) {
            foreach ($rows as $row) {
                foreach ([$row->getPurposePhrase(), $row->getRetentionPhrase()] as $phrase) {
                    if ($phrase !== '') {
                        $phrases[$phrase] = $phrase;
                    }
                }
            }
        }
        $wording = $phrases === [] ? [] : $this->translator->inStore($storeId, array_values($phrases));
        $changes = $this->changes->sinceCurrentRevision();
        $first = $changes->getChanges()[0] ?? null;

        return [
            'trackers' => $this->rowsPresenter->present($rows, $wording, $storeId),
            'changes' => [
                'revision' => $changes->getRevision(),
                'added' => $changes->count(TrackerChangeKind::Added),
                'edited' => $changes->count(TrackerChangeKind::Edited),
                'removed' => $changes->count(TrackerChangeKind::Removed),
                'since' => $first?->getChangedAt()->format(self::UTC_ISO_8601),
            ],
            'lifetimeDays' => intdiv($this->consentSettings->getLifetime($storeId), self::SECONDS_PER_DAY),
        ];
    }
}
