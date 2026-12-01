<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Document;

use Hryvinskyi\CookieConsent\Api\Data\AskAgain;
use Hryvinskyi\CookieConsent\Api\Data\ConsentRecordInterface;
use Hryvinskyi\CookieConsent\Api\Data\DecisionMethod;
use Hryvinskyi\CookieConsent\Api\Data\RecordCategoryStateInterface;
use Hryvinskyi\CookieConsent\Api\Data\RecordDetailInterface;
use Hryvinskyi\CookieConsent\Api\Data\ShownBannerInterface;
use Hryvinskyi\CookieConsent\Model\Store\StoreFactsInterface;
use Psr\Clock\ClockInterface;

/**
 * Lays a record's detail out as the blocks of its sheet, in reading order, every label worded for the reader
 *
 * Top to bottom: a line saying a test-mode record is one; the consent id, the store and the choice with when it was
 * made; each category allowed, not allowed or always on; where it was made, the page, the store view, the
 * revision, when the visitor is asked again and when the record is deleted; what the visitor was shown; the
 * history of the id when it holds more than this record; and when the document was made.
 *
 * The record's address and user agent are left out: the record's page in the admin shows neither, and the sheet is
 * handed to the person the record is about. Texts the store or the visitor wrote — category names, the banner's
 * wording, the page — are put on the sheet as they were stored, never through the translator.
 */
class RecordSheet
{
    private const LIST_SEPARATOR = ', ';

    /**
     * @param SheetLineFactoryInterface $lines
     * @param DecisionWording $decisions
     * @param StoreFactsInterface $stores
     * @param ClockInterface $clock
     */
    public function __construct(
        private readonly SheetLineFactoryInterface $lines,
        private readonly DecisionWording $decisions,
        private readonly StoreFactsInterface $stores,
        private readonly ClockInterface $clock
    ) {
    }

    /**
     * The sheet's blocks for the record's detail
     *
     * @param RecordDetailInterface $detail
     * @param LabelTranslatorInterface $labels
     * @param TimeFormatterInterface $times
     * @return list<SheetLineInterface>
     */
    public function lines(
        RecordDetailInterface $detail,
        LabelTranslatorInterface $labels,
        TimeFormatterInterface $times
    ): array {
        $now = $this->clock->now()->getTimestamp();

        return [
            ...$this->top($detail->getRecord(), $labels, $times),
            ...$this->categories($detail, $labels),
            ...$this->facts($detail, $labels, $times),
            ...$this->shown($detail->getShown(), $labels),
            ...$this->history($detail, $labels, $times),
            $this->lines->paragraph(
                $labels->translate('This document was made on %1.', [$this->zoned($now, $times)])
            ),
        ];
    }

    /**
     * The test-mode line, the heading, the consent id, the store and the choice with its time
     *
     * @param ConsentRecordInterface $record
     * @param LabelTranslatorInterface $labels
     * @param TimeFormatterInterface $times
     * @return list<SheetLineInterface>
     */
    private function top(
        ConsentRecordInterface $record,
        LabelTranslatorInterface $labels,
        TimeFormatterInterface $times
    ): array {
        $lines = [];
        if ($record->isTest()) {
            $lines[] = $this->lines->paragraph($labels->translate('Made in test mode: not a visitor’s choice'));
        }
        $method = $record->getMethod();
        $lines[] = $this->lines->heading($labels->translate('Consent record'));
        $lines[] = $this->lines->pair($labels->translate('Consent ID'), $record->getConsentId());
        $lines[] = $this->lines->pair(
            $labels->translate('Store'),
            $this->stores->storeName($record->getStoreId()) ?? $labels->translate('Not known')
        );
        $lines[] = $this->lines->pair(
            $labels->translate('Choice'),
            $this->decisions->choice($method, $labels) . "\n"
            . $this->decisions->when($method, $this->zoned($record->getDecidedAt(), $times), $labels)
        );

        return $lines;
    }

    /**
     * Each category of the record's snapshot and what the record says of it
     *
     * Without the snapshot the categories cannot be named, so the granted codes are listed as stored.
     *
     * @param RecordDetailInterface $detail
     * @param LabelTranslatorInterface $labels
     * @return list<SheetLineInterface>
     */
    private function categories(RecordDetailInterface $detail, LabelTranslatorInterface $labels): array
    {
        $lines = [$this->lines->heading($labels->translate('Categories'))];
        if (!$detail->hasSnapshot()) {
            $codes = $detail->getRecord()->getGrantedCodes();
            $lines[] = $this->lines->paragraph(
                $labels->translate('The categories of this record’s revision are no longer stored.')
            );
            $lines[] = $this->lines->pair(
                $labels->translate('Allowed codes'),
                $codes === [] ? $labels->translate('None') : implode(self::LIST_SEPARATOR, $codes)
            );

            return $lines;
        }
        foreach ($detail->getCategories() as $category) {
            $lines[] = $this->lines->pair($category->getName(), $this->state($category, $labels));
        }

        return $lines;
    }

    /**
     * A category's state as a word
     *
     * @param RecordCategoryStateInterface $category
     * @param LabelTranslatorInterface $labels
     * @return string
     */
    private function state(RecordCategoryStateInterface $category, LabelTranslatorInterface $labels): string
    {
        if ($category->isEssential()) {
            return $labels->translate('Always on');
        }

        return $labels->translate($category->isAllowed() ? 'Allowed' : 'Not allowed');
    }

    /**
     * The facts: where it was made, the store view, the revision, when it is asked again and when it is deleted
     *
     * @param RecordDetailInterface $detail
     * @param LabelTranslatorInterface $labels
     * @param TimeFormatterInterface $times
     * @return list<SheetLineInterface>
     */
    private function facts(
        RecordDetailInterface $detail,
        LabelTranslatorInterface $labels,
        TimeFormatterInterface $times
    ): array {
        $record = $detail->getRecord();
        $raisedAt = $detail->getRevisionRaisedAt();
        $revision = (string) $record->getRevision();

        return [
            $this->lines->heading($labels->translate('Details')),
            $this->lines->pair($labels->translate('Made in'), $this->decisions->madeIn($record, $labels)),
            $this->lines->pair($labels->translate('Page'), $this->decisions->page($record, $labels)),
            $this->lines->pair($labels->translate('Store view'), $this->storeView($record->getStoreId(), $labels)),
            $this->lines->pair(
                $labels->translate('Revision'),
                $raisedAt === null
                    ? $revision
                    : $labels->translate('%1, in force since %2', [$revision, $times->date($raisedAt)])
            ),
            $this->lines->pair($labels->translate('Asked again'), $this->askedAgain($detail, $labels, $times)),
            $this->lines->pair(
                $labels->translate('Record deleted'),
                $labels->translate('On %1', [$times->date($detail->getDeletedAt())])
            ),
        ];
    }

    /**
     * The store view's name with its locale; a deleted one by its id
     *
     * @param int $storeId
     * @param LabelTranslatorInterface $labels
     * @return string
     */
    private function storeView(int $storeId, LabelTranslatorInterface $labels): string
    {
        $name = $this->stores->viewName($storeId);
        if ($name === null) {
            return $labels->translate('Deleted store view (ID %1)', [(string) $storeId]);
        }
        $locale = $this->stores->viewLocale($storeId);

        return $locale === null ? $name : $name . ' (' . $locale . ')';
    }

    /**
     * When the visitor is asked again
     *
     * @param RecordDetailInterface $detail
     * @param LabelTranslatorInterface $labels
     * @param TimeFormatterInterface $times
     * @return string
     */
    private function askedAgain(
        RecordDetailInterface $detail,
        LabelTranslatorInterface $labels,
        TimeFormatterInterface $times
    ): string {
        $at = $detail->getAskAgainAt();
        if ($detail->getAskAgain() === AskAgain::At && $at !== null) {
            return $labels->translate('On %1, or when the revision is raised', [$times->date($at)]);
        }

        return $labels->translate(match ($detail->getAskAgain()) {
            AskAgain::NextVisit => 'On the next visit',
            AskAgain::WhileSignal => 'Not asked while the browser sends the signal',
            AskAgain::At, AskAgain::Unknown => 'Not known: the settings of this revision are no longer stored',
        });
    }

    /**
     * What the visitor was shown: the banner's wording, or the notice shown instead, and the declaration's size
     *
     * @param ShownBannerInterface $shown
     * @param LabelTranslatorInterface $labels
     * @return list<SheetLineInterface>
     */
    private function shown(ShownBannerInterface $shown, LabelTranslatorInterface $labels): array
    {
        $lines = [
            $this->lines->heading($labels->translate('What the visitor was shown')),
            ...$this->wording($shown, $labels),
        ];
        if ($shown->hasDeclaration()) {
            $lines[] = $this->lines->paragraph($labels->translate('The declaration listed %1 in %2.', [
                $labels->translate(
                    $shown->getTrackerCount() === 1 ? '%1 tracker' : '%1 trackers',
                    [(string) $shown->getTrackerCount()]
                ),
                $labels->translate(
                    $shown->getCategoryCount() === 1 ? '%1 category' : '%1 categories',
                    [(string) $shown->getCategoryCount()]
                ),
            ]));
        }

        return $lines;
    }

    /**
     * The banner's title, message and buttons, or the notice shown instead, or a line saying it was not kept
     *
     * @param ShownBannerInterface $shown
     * @param LabelTranslatorInterface $labels
     * @return list<SheetLineInterface>
     */
    private function wording(ShownBannerInterface $shown, LabelTranslatorInterface $labels): array
    {
        if (!$shown->hasWording()) {
            return [
                $this->lines->paragraph($labels->translate('The wording shown at this revision was not kept.')),
            ];
        }
        if ($shown->isSignalNotice()) {
            return [
                $this->lines->paragraph($labels->translate('No banner. A notice instead:')),
                $this->lines->pair($labels->translate('Notice'), $shown->getMessage()),
                $this->lines->pair(
                    $labels->translate('Buttons'),
                    $labels->translate('OK') . self::LIST_SEPARATOR . $labels->translate('Change')
                ),
            ];
        }

        return [
            $this->lines->pair($labels->translate('Title'), $shown->getTitle()),
            $this->lines->pair($labels->translate('Message'), $shown->getMessage()),
            $this->lines->pair(
                $labels->translate('Buttons'),
                implode(self::LIST_SEPARATOR, $shown->getButtonLabels())
            ),
        ];
    }

    /**
     * Every record of the consent id, oldest first, when there is more than this one
     *
     * @param RecordDetailInterface $detail
     * @param LabelTranslatorInterface $labels
     * @param TimeFormatterInterface $times
     * @return list<SheetLineInterface>
     */
    private function history(
        RecordDetailInterface $detail,
        LabelTranslatorInterface $labels,
        TimeFormatterInterface $times
    ): array {
        $history = $detail->getHistory();
        if (count($history) < 2) {
            return [];
        }
        $names = $this->optionalNames($detail);
        $lines = [$this->lines->heading($labels->translate('History of this ID'))];
        foreach ($history as $entry) {
            $title = $this->entryTitle($entry, $names, $labels);
            if ($entry->sameDecisionAs($detail->getRecord())) {
                $title = $labels->translate('%1 (this record)', [$title]);
            }
            $lines[] = $this->lines->pair(
                $times->dateTime($entry->getDecidedAt()),
                $title . "\n" . $labels->translate('%1, revision %2', [
                    $this->decisions->where($entry, $labels),
                    (string) $entry->getRevision(),
                ])
            );
        }

        return $lines;
    }

    /**
     * An entry of the history as its choice; an own choice with the categories it allowed beyond the essential
     *
     * @param ConsentRecordInterface $entry
     * @param array<string,?string> $names category names by code, null for an essential category
     * @param LabelTranslatorInterface $labels
     * @return string
     */
    private function entryTitle(ConsentRecordInterface $entry, array $names, LabelTranslatorInterface $labels): string
    {
        $choice = $this->decisions->choice($entry->getMethod(), $labels);
        if ($entry->getMethod() !== DecisionMethod::Custom) {
            return $choice;
        }
        $allowed = [];
        foreach ($entry->getGrantedCodes() as $code) {
            if (array_key_exists($code, $names) && $names[$code] === null) {
                continue;
            }
            $allowed[] = $names[$code] ?? $code;
        }

        return $labels->translate('%1: %2', [
            $choice,
            $allowed === [] ? $labels->translate('Necessary only') : implode(self::LIST_SEPARATOR, $allowed),
        ]);
    }

    /**
     * The snapshot's category names by code, null for an essential category, which an own choice always holds
     *
     * A code the snapshot does not name — a category added or removed between two records of the history — is
     * not in the map and is shown as stored.
     *
     * @param RecordDetailInterface $detail
     * @return array<string, ?string>
     */
    private function optionalNames(RecordDetailInterface $detail): array
    {
        $names = [];
        foreach ($detail->getCategories() as $category) {
            $names[$category->getCode()] = $category->isEssential() ? null : $category->getName();
        }

        return $names;
    }

    /**
     * A time with the reader's offset, such as "13 November 2026, 20:41:55 (UTC+1)"
     *
     * @param int $at
     * @param TimeFormatterInterface $times
     * @return string
     */
    private function zoned(int $at, TimeFormatterInterface $times): string
    {
        return $times->dateTime($at) . ' (' . $times->offset($at) . ')';
    }
}
