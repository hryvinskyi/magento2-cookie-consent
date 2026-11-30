/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Trackers tab's data as the server answers it, for tests: the shared contract fixture
 * (`Test/_contract/admin-pages/declaration-trackers.json`: nineteen trackers in the default texts, three of them
 * changed since revision 4), a German store view's listing of them, and the answers of the endpoints built from
 * them. Each call returns a fresh copy.
 */
import { readFileSync } from 'node:fs';
import { parseTrackerListing, parseTrackerWriteAnswer } from '../declaration/trackers/adapters/tracker-data.ts';
import type { TrackerListing, TrackerWriteAnswer } from '../declaration/trackers/domain/tracker-model.ts';

const CONTRACT = new URL('../../../../Test/_contract/admin-pages/declaration-trackers.json', import.meta.url);

export type JsonObject = Record<string, unknown>;

const isObject = (value: unknown): value is JsonObject => typeof value === 'object' && value !== null && !Array.isArray(value);

/** The contract fixture, as the server answers a read. */
export function contractListing(): JsonObject {
    const value: unknown = JSON.parse(readFileSync(CONTRACT, 'utf8'));
    if (!isObject(value) || !Array.isArray(value['trackers'])) {
        throw new Error('Test/_contract/admin-pages/declaration-trackers.json: expected {"trackers": [row], …}');
    }
    return value;
}

/** The raw rows of the default texts. */
export function rawTrackers(): JsonObject[] {
    const rows = contractListing()['trackers'];
    if (!Array.isArray(rows)) {
        throw new Error('The fixture has trackers');
    }
    return rows.filter(isObject);
}

/** The German store view's texts, by tracker name; a tracker without one falls back to the English text. */
const GERMAN: Readonly<Record<string, string>> = {
    _ga: 'Unterscheidet Besucher, um Besuche und wiederkehrende Besucher zu zählen.',
    '_ga_*': 'Speichert den Zustand eines Besuchs für Google Analytics.',
    _clck: 'Erkennt wiederkehrende Besucher in Nutzungsaufzeichnungen.',
    _fbp: 'Identifiziert einen Browser, um Meta-Anzeigen zu messen und auszuliefern.',
    store: 'Merkt sich die gewählte Sprache und den gewählten Shop.',
};

/** The rows as the German store view lists them: its own text where it has one, else the default text. */
export function germanTrackers(): JsonObject[] {
    return rawTrackers().map((row) => {
        const pattern = String(row['pattern']);
        const german = GERMAN[pattern];
        const fallback = isObject(row['fallback']) ? row['fallback'] : { purpose: '', retention: '' };
        return german === undefined
            ? { ...row, ownText: false, needsText: true }
            : {
                ...row,
                storeText: { purpose: german, retention: '' },
                fallback,
                ownText: true,
                needsText: false,
            };
    });
}

/** A listing answer of these rows: the contract's changes and lifetime unless given. */
export function listingOf(rows: readonly JsonObject[], fields: JsonObject = {}): TrackerListing {
    const base = contractListing();
    return parseTrackerListing({ ...base, trackers: rows, ...fields }, '$');
}

/** A write answer of these rows. */
export function written(
    rows: readonly JsonObject[],
    fields: { readonly id?: number | null; readonly refused?: JsonObject | null; readonly changes?: JsonObject } = {},
): TrackerWriteAnswer {
    const base = contractListing();
    return parseTrackerWriteAnswer({
        ...base,
        trackers: rows,
        changes: fields.changes ?? base['changes'],
        id: fields.id ?? null,
        refused: fields.refused ?? null,
    }, '$');
}

/** The rows with one changed. */
export const withRow = (rows: readonly JsonObject[], pattern: string, fields: JsonObject): JsonObject[] =>
    rows.map((row) => (row['pattern'] === pattern ? { ...row, ...fields } : row));

/** The row of a tracker. */
export function rowOf(rows: readonly JsonObject[], pattern: string): JsonObject {
    const row = rows.find((candidate) => candidate['pattern'] === pattern);
    if (row === undefined) {
        throw new Error(`The fixture has no tracker ${pattern}`);
    }
    return row;
}

/** The changes with other counts. */
export const changesOf = (fields: JsonObject): JsonObject => {
    const base = contractListing()['changes'];
    return { ...(isObject(base) ? base : {}), ...fields };
};

/** The link a paused action of the fixture's text help offers. */
export const PAUSE_LINK = { label: 'Change', url: 'https://admin.test/admin/helper/settings/key/k/' } as const;

/**
 * Text help in the page's document, as an implementation words it: a paused suggestion links to where it is switched
 * back on, a paused translation offers no link; `words` replaces the implementation's words.
 */
export function textHelpData(
    suggest: 'available' | 'paused' | 'not_configured' = 'available',
    translate: 'available' | 'paused' | 'not_configured' = 'available',
    words: Readonly<Record<string, string>> = {},
): JsonObject {
    return {
        present: true,
        presentation: {
            suggestLabel: 'Suggest a purpose',
            suggestAgainLabel: 'Suggest another',
            translateLabel: 'Translate',
            busyLabel: 'Writing…',
            attribution: 'Suggested by the helper',
            attributionNote: 'Read it before you save.',
            discardLabel: 'Discard',
            notSetUpText: 'Set up the helper to write purposes for you.',
            ...words,
        },
        setUp: { label: 'Set it up', url: 'https://admin.test/helper/setup/' },
        availability: {
            suggest: {
                state: suggest,
                reason: suggest === 'paused' ? 'The daily limit is reached.' : '',
                link: suggest === 'paused' ? { ...PAUSE_LINK } : null,
            },
            translate: { state: translate, reason: translate === 'paused' ? 'Translations are switched off.' : '', link: null },
        },
        translate: 'https://admin.test/cookieconsent/texthelp/translate/key/k/',
    };
}
