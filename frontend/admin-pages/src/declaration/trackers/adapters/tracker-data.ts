/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Reads what the Trackers tab's endpoints answer into the tab's model. Every field is read; the first wrong one
 * throws a `ContractError` naming its path. Counts are whole numbers of zero or more; a moment arrives as ISO 8601
 * in UTC and becomes unix seconds.
 */
import {
    at,
    bool,
    branded,
    ContractError,
    filledText,
    finite,
    items,
    optional,
    record,
    text,
    type Fields,
} from '@hryvinskyi/admin-ui';
import {
    CHANGES,
    HELP_OUTCOMES,
    PATTERN_REASONS,
    REFUSAL_REASONS,
    SOURCES,
    STORAGE_KINDS,
    type Change,
    type HelpAnswer,
    type HelpOutcome,
    type PatternReason,
    type RefusalReason,
    type Source,
    type StorageKind,
    type TrackerChanges,
    type TrackerListing,
    type TrackerRefusal,
    type TrackerRow,
    type TrackerText,
    type TrackerWriteAnswer,
} from '../domain/tracker-model.ts';

const oneOf =
    <T extends string>(known: readonly T[]) =>
    (raw: string): raw is T =>
        known.some((value) => value === raw);

const isKind = oneOf<StorageKind>(STORAGE_KINDS);
const isSource = oneOf<Source>(SOURCES);
const isChange = oneOf<Change>(CHANGES);
const isReason = oneOf<RefusalReason>(REFUSAL_REASONS);
const isPatternReason = oneOf<PatternReason>(PATTERN_REASONS);
const isOutcome = oneOf<HelpOutcome>(HELP_OUTCOMES);

/** A whole number of zero or more. */
function count(value: unknown, path: string): number {
    const number = finite(value, path);
    if (!Number.isInteger(number) || number < 0) {
        throw new ContractError(path, 'a whole number of zero or more');
    }
    return number;
}

/** An ISO 8601 moment as unix seconds. */
function isoMoment(value: unknown, path: string): number {
    const moment = Date.parse(filledText(value, path));
    if (Number.isNaN(moment)) {
        throw new ContractError(path, 'a moment, ISO 8601');
    }
    return Math.floor(moment / 1000);
}

function trackerText(value: unknown, path: string): TrackerText {
    const fields = record(value, path);
    return {
        purpose: text(fields['purpose'], at(path, 'purpose')),
        retention: text(fields['retention'], at(path, 'retention')),
    };
}

const change = (value: unknown, path: string): Change => branded(isChange, value, path, 'a net change');
const patternReason = (value: unknown, path: string): PatternReason => branded(isPatternReason, value, path, 'a pattern reason');

export function parseTrackerRow(value: unknown, path: string): TrackerRow {
    const fields = record(value, path);
    return {
        id: count(fields['id'], at(path, 'id')),
        pattern: filledText(fields['pattern'], at(path, 'pattern')),
        kind: branded(isKind, fields['kind'], at(path, 'kind'), 'a storage kind'),
        category: filledText(fields['category'], at(path, 'category')),
        provider: text(fields['provider'], at(path, 'provider')),
        providerUrl: text(fields['providerUrl'], at(path, 'providerUrl')),
        required: bool(fields['required'], at(path, 'required')),
        source: branded(isSource, fields['source'], at(path, 'source'), 'a source'),
        createdAt: isoMoment(fields['createdAt'], at(path, 'createdAt')),
        defaultText: optional(fields, 'defaultText', at(path, 'defaultText'), trackerText) ?? null,
        storeText: optional(fields, 'storeText', at(path, 'storeText'), trackerText) ?? null,
        fallback: trackerText(fields['fallback'], at(path, 'fallback')),
        reference: trackerText(fields['reference'], at(path, 'reference')),
        ownText: bool(fields['ownText'], at(path, 'ownText')),
        needsText: bool(fields['needsText'], at(path, 'needsText')),
        change: optional(fields, 'change', at(path, 'change'), change) ?? null,
        followsLifetime: bool(fields['followsLifetime'], at(path, 'followsLifetime')),
    };
}

function trackerChanges(value: unknown, path: string): TrackerChanges {
    const fields = record(value, path);
    return {
        revision: count(fields['revision'], at(path, 'revision')),
        added: count(fields['added'], at(path, 'added')),
        edited: count(fields['edited'], at(path, 'edited')),
        removed: count(fields['removed'], at(path, 'removed')),
        since: optional(fields, 'since', at(path, 'since'), isoMoment) ?? null,
    };
}

/** The trackers of a scope with what changed: `{"trackers": [row], "changes": {…}, "lifetimeDays"}`. */
export function parseTrackerListing(value: unknown, path: string): TrackerListing {
    const fields = record(value, path);
    return {
        trackers: items(fields['trackers'], at(path, 'trackers'), parseTrackerRow),
        changes: trackerChanges(fields['changes'], at(path, 'changes')),
        lifetimeDays: count(fields['lifetimeDays'], at(path, 'lifetimeDays')),
    };
}

function refusal(value: unknown, path: string): TrackerRefusal {
    const fields = record(value, path);
    return {
        reason: branded(isReason, fields['reason'], at(path, 'reason'), 'a refusal reason'),
        patternReason: optional(fields, 'patternReason', at(path, 'patternReason'), patternReason) ?? null,
    };
}

/** What a tracker write answers: the listing, the id written and the refusal. */
export function parseTrackerWriteAnswer(value: unknown, path: string): TrackerWriteAnswer {
    const fields = record(value, path);
    return {
        ...parseTrackerListing(value, path),
        id: optional(fields, 'id', at(path, 'id'), count) ?? null,
        refused: optional(fields, 'refused', at(path, 'refused'), refusal) ?? null,
    };
}

const optionalText = (fields: Fields, key: string, path: string): string => optional(fields, key, at(path, key), text) ?? '';

/** What text help answered: `{"outcome", "text"?, "category"?, "provider"?, "providerUrl"?, "retention"?, "reason"?}`. */
export function parseHelpAnswer(value: unknown, path: string): HelpAnswer {
    const fields = record(value, path);
    return {
        outcome: branded(isOutcome, fields['outcome'], at(path, 'outcome'), 'an outcome of text help'),
        text: optionalText(fields, 'text', path),
        category: optionalText(fields, 'category', path),
        provider: optionalText(fields, 'provider', path),
        providerUrl: optionalText(fields, 'providerUrl', path),
        retention: optionalText(fields, 'retention', path),
        reason: optionalText(fields, 'reason', path),
    };
}
