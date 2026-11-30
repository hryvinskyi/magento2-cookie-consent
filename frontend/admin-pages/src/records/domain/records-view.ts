/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The view arithmetic the Records page needs and the server did not do: which filters are set, what the "Allowed"
 * column says for each method, which word introduces a record's time, what the notice says about addresses for the
 * store view picked, where an export strip stands, and the list once a history was deleted from it. Each answer is a
 * code the page words; nothing here holds wording.
 */
import type { AddressMode, ConsentId, ExportState, ExportStatus, Filters, Method, NoticeFacts, RecordList, RecordRow } from './model.ts';

export const DEFAULT_FILTERS: Filters = Object.freeze({ period: 'all', store: null, method: null, test: false });

/** Whether any filter differs from the list as it opens. */
export const filtersSet = (filters: Filters): boolean =>
    filters.period !== DEFAULT_FILTERS.period
    || filters.store !== DEFAULT_FILTERS.store
    || filters.method !== DEFAULT_FILTERS.method
    || filters.test !== DEFAULT_FILTERS.test;

/** What a row's "Allowed" column says: every category, only the necessary one, or the names it allowed. */
export type Allowed =
    | { readonly kind: 'everything' }
    | { readonly kind: 'necessary' }
    | { readonly kind: 'names'; readonly names: readonly string[] };

const EVERYTHING: Allowed = Object.freeze({ kind: 'everything' });
const NECESSARY: Allowed = Object.freeze({ kind: 'necessary' });

const ALLOWED_BY_METHOD = {
    accept_all: () => EVERYTHING,
    custom: (row) => (row.allowed.length === 0 ? NECESSARY : { kind: 'names', names: row.allowed }),
    reject_all: () => NECESSARY,
    gpc: () => NECESSARY,
    withdraw: () => NECESSARY,
} as const satisfies Record<Method, (row: RecordRow) => Allowed>;

export const allowedOf = (row: RecordRow): Allowed => ALLOWED_BY_METHOD[row.method](row);

/** The word a record's time is introduced with: a choice is chosen, a signal applied, a withdrawal withdrawn. */
export type WhenKind = 'chosen' | 'applied' | 'withdrawn';

const WHEN_BY_METHOD = {
    accept_all: 'chosen',
    custom: 'chosen',
    reject_all: 'chosen',
    gpc: 'applied',
    withdraw: 'withdrawn',
} as const satisfies Record<Method, WhenKind>;

export const whenKindOf = (method: Method): WhenKind => WHEN_BY_METHOD[method];

/**
 * A time zone's offset from UTC as the drawer writes it after "UTC": `+1`, `−5:30`, or nothing at UTC itself.
 *
 * @param minutes east of UTC
 */
export function utcOffset(minutes: number): string {
    if (minutes === 0) {
        return '';
    }
    const sign = minutes > 0 ? '+' : '−';
    const whole = Math.abs(minutes);
    const hours = Math.floor(whole / 60);
    const rest = whole % 60;
    return rest === 0 ? `${sign}${hours}` : `${sign}${hours}:${String(rest).padStart(2, '0')}`;
}

/** What a record keeps of the visitor's address for the store view picked; `depends` when the store views differ. */
export function addressOf(notice: NoticeFacts, store: number | null): AddressMode | 'depends' {
    const mode = store === null ? notice.address.all : (notice.address.stores.get(store) ?? notice.address.all);
    return mode ?? 'depends';
}

/** What the export strip shows: nothing, the file being prepared, the file ready, or a failure. */
export type StripKind = 'none' | 'preparing' | 'ready' | 'failed';

const STRIP_BY_STATUS = {
    queued: 'preparing',
    running: 'preparing',
    ready: 'ready',
    cancelled: 'none',
    failed: 'failed',
} as const satisfies Record<ExportStatus, StripKind>;

export const stripOf = (exportState: ExportState | null): StripKind =>
    exportState === null ? 'none' : STRIP_BY_STATUS[exportState.status];

/** Whether the file is still being built, so the page keeps asking how far it has got. */
export const isPreparing = (exportState: ExportState | null): boolean => stripOf(exportState) === 'preparing';

/** The list after a history was deleted: every row of it gone, the total lowered by what the server deleted. */
export function withoutHistory(list: RecordList, history: ReadonlySet<ConsentId>, deleted: number): RecordList {
    return {
        ...list,
        records: list.records.filter((row) => !history.has(row.consentId)),
        total: Math.max(0, list.total - deleted),
    };
}

/** What the card shows for a loaded list: its rows, nothing recorded at all yet, or nothing the filters match. */
export type ListKind = 'rows' | 'empty' | 'no-match';

export function listKindOf(list: RecordList, filters: Filters): ListKind {
    if (list.records.length > 0) {
        return 'rows';
    }
    return filtersSet(filters) ? 'no-match' : 'empty';
}
