/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the Trackers tab lists: which trackers the chips and the search leave, how they group under the categories in
 * the order visitors see them, and what a row says in the scope shown.
 *
 * A row reads the scope's own purpose, else what it falls back to (the default text, or the source phrase as the
 * store view's storefront words it); a store view that falls back says so. *Needs text* lists the trackers a person
 * still has to write a purpose for in the scope. A group is left out when the chips or the search leave it empty.
 */
import type { CategoryRow } from '../../domain/model.ts';
import { DEFAULT_SCOPE, type TrackerRow } from './tracker-model.ts';

export const FILTERS = ['all', 'text', 'changed'] as const;
export type Filter = (typeof FILTERS)[number];

export interface Counts {
    readonly all: number;
    readonly text: number;
    readonly changed: number;
}

export const countsOf = (rows: readonly TrackerRow[]): Counts => ({
    all: rows.length,
    text: rows.filter((row) => row.needsText).length,
    changed: rows.filter((row) => row.change !== null).length,
});

/** What the scope shows as the tracker's purpose and whether it is the scope's own. */
export interface ShownPurpose {
    readonly text: string;
    /** The scope shows another language's text, or none. */
    readonly falling: boolean;
}

export function shownPurpose(row: TrackerRow, scope: number): ShownPurpose {
    const own = scope === DEFAULT_SCOPE ? row.defaultText?.purpose : row.storeText?.purpose;
    const text = own !== undefined && own !== '' ? own : row.fallback.purpose;
    return { text, falling: scope !== DEFAULT_SCOPE && text !== '' && !row.ownText };
}

/** What the scope shows as how long the tracker is kept. */
export function shownRetention(row: TrackerRow, scope: number): string {
    const own = scope === DEFAULT_SCOPE ? row.defaultText?.retention : row.storeText?.retention;
    return own !== undefined && own !== '' ? own : row.fallback.retention;
}

/** The words of a row a missing text is flagged with. */
export type RowWarning = 'noPurpose' | 'showsDefault' | null;

export function warningOf(row: TrackerRow, scope: number): RowWarning {
    const shown = shownPurpose(row, scope);
    if (shown.text === '') {
        return 'noPurpose';
    }
    return shown.falling ? 'showsDefault' : null;
}

const FILTER_RULES: { readonly [F in Filter]: (row: TrackerRow) => boolean } = {
    all: () => true,
    text: (row) => row.needsText,
    changed: (row) => row.change !== null,
};

/** Whether a row matches what was typed in the search: its name, provider or purpose, in any case. */
function matches(row: TrackerRow, scope: number, query: string): boolean {
    const needle = query.trim().toLowerCase();
    return needle === '' || `${row.pattern} ${row.provider} ${shownPurpose(row, scope).text}`.toLowerCase().includes(needle);
}

export interface View {
    readonly filter: Filter;
    readonly query: string;
    /** The category the trackers are narrowed to; null for every category. */
    readonly category: string | null;
    readonly scope: number;
}

/** The trackers the chips, the search and the category leave. */
export const visibleRows = (rows: readonly TrackerRow[], view: View): readonly TrackerRow[] =>
    rows.filter(
        (row) =>
            FILTER_RULES[view.filter](row) &&
            (view.category === null || row.category === view.category) &&
            matches(row, view.scope, view.query),
    );

export interface Group {
    readonly code: string;
    /** The category; null for a tracker whose category is not listed. */
    readonly category: CategoryRow | null;
    readonly rows: readonly TrackerRow[];
}

/** The groups in the order of the categories; the trackers of an unlisted category come last. */
export function groupsOf(rows: readonly TrackerRow[], categories: readonly CategoryRow[], narrowed: boolean): readonly Group[] {
    const listed = categories.map((category) => ({
        code: category.code,
        category,
        rows: rows.filter((row) => row.category === category.code),
    }));
    const known = new Set(categories.map((category) => category.code));
    const unlisted = [...new Set(rows.map((row) => row.category).filter((code) => !known.has(code)))].map((code) => ({
        code,
        category: null,
        rows: rows.filter((row) => row.category === code),
    }));
    return [...listed, ...unlisted].filter((group) => group.rows.length > 0 || !narrowed);
}

/** How a group is offered to visitors. */
export type GroupStatus = 'alwaysOn' | 'offered' | 'notOffered';

export const statusOf = (category: CategoryRow | null): GroupStatus =>
    category === null || !category.offered ? 'notOffered' : category.essential ? 'alwaysOn' : 'offered';
