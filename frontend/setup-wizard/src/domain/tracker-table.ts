/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Trackers table as the draft stands: one row per tracker of the three kinds — the declared ones first, then the
 * known ones, then the waiting names, each kind in the slice's order — with the category each has in the draft, the
 * filter chips' counts, and which rows a chip shows.
 *
 * A waiting name needs a category until it is classified with one; a suggestion only pre-fills it. A declared or
 * known tracker always has its category.
 */
import {
    categoryOf,
    needingCategory,
    prefill,
    type Classification,
    type DeclaredTracker,
    type KnownTracker,
    type TrackersState,
    type WaitingTracker,
} from './tracker-draft.ts';

export interface TrackerRowData {
    declared: {
        readonly tracker: DeclaredTracker;
        /** Moved to another category in the draft. */
        readonly moved: boolean;
    };
    known: {
        readonly entry: KnownTracker;
        /** Declared when everything is saved. */
        readonly added: boolean;
    };
    waiting: {
        readonly waiting: WaitingTracker;
        /** Null while the name is not classified. */
        readonly classification: Classification | null;
        /** What its controls show: the classification, else the suggestion's pre-fill. */
        readonly shown: Classification;
    };
}

export type TrackerRowKind = keyof TrackerRowData;

export type TrackerRow<K extends TrackerRowKind = TrackerRowKind> = {
    [P in K]: {
        readonly kind: P;
        /** Unique among the table's rows. */
        readonly key: string;
        readonly name: string;
        /** The category it has in the draft; empty while it needs one. */
        readonly category: string;
    } & TrackerRowData[P];
}[K];

export function trackerRows(state: TrackersState): readonly TrackerRow[] {
    const added = new Set(state.added);
    const declared = state.stored.declared.map((tracker): TrackerRow<'declared'> => ({
        kind: 'declared',
        key: `declared:${tracker.id}`,
        name: tracker.name,
        category: categoryOf(state, tracker),
        tracker,
        moved: state.moved.has(tracker.id),
    }));
    const known = state.stored.known.map((entry): TrackerRow<'known'> => ({
        kind: 'known',
        key: `known:${entry.key}`,
        name: entry.name,
        category: entry.category,
        entry,
        added: added.has(entry.key),
    }));
    const waiting = state.stored.waiting.map((item): TrackerRow<'waiting'> => {
        const classification = state.classified.get(item.id) ?? null;
        return {
            kind: 'waiting',
            key: `waiting:${item.id}`,
            name: item.name,
            category: classification?.category ?? '',
            waiting: item,
            classification,
            shown: classification ?? prefill(item),
        };
    });
    return [...declared, ...known, ...waiting];
}

export const needsCategory = (row: TrackerRow): boolean => row.category === '';

/** What a chip shows: every row, the rows that need a category, or one category's rows. */
export type TrackerFilter =
    | { readonly kind: 'all' }
    | { readonly kind: 'needs' }
    | { readonly kind: 'category'; readonly code: string };

const MATCHES: { readonly [K in TrackerFilter['kind']]: (row: TrackerRow, filter: Extract<TrackerFilter, { kind: K }>) => boolean } = {
    all: () => true,
    needs: (row) => needsCategory(row),
    category: (row, filter) => row.category === filter.code,
};

function matches<K extends TrackerFilter['kind']>(row: TrackerRow, filter: Extract<TrackerFilter, { kind: K }>): boolean {
    const match: (row: TrackerRow, filter: Extract<TrackerFilter, { kind: K }>) => boolean = MATCHES[filter.kind];
    return match(row, filter);
}

export const filterRows = (rows: readonly TrackerRow[], filter: TrackerFilter): readonly TrackerRow[] =>
    rows.filter((row) => matches(row, filter));

export interface ChipCounts {
    readonly all: number;
    readonly needs: number;
    /** Per category code, for every code given, in the order given. */
    readonly categories: ReadonlyMap<string, number>;
}

export function chipCounts(rows: readonly TrackerRow[], codes: readonly string[]): ChipCounts {
    return {
        all: rows.length,
        needs: rows.filter(needsCategory).length,
        categories: new Map(codes.map((code) => [code, rows.filter((row) => row.category === code).length])),
    };
}

/**
 * The filter that applies: "Needs a category" falls back to every row once nothing needs one, so the table never
 * stays empty behind a chip that is no longer shown.
 */
export const effectiveFilter = (filter: TrackerFilter, state: TrackersState): TrackerFilter =>
    filter.kind === 'needs' && needingCategory(state).length === 0 ? { kind: 'all' } : filter;
