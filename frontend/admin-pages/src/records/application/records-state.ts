/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the Records page shows, and how it changes: the filters and the page of the list reached through them, the
 * find field, the drawer with the record opened and the deletion of its history, and the export strip.
 *
 * Changing a filter starts the list over at its first page. A record found by its id opens in the drawer and marks
 * its row while the drawer is open. Deleting a history closes the drawer, takes every listed row of that history off
 * the list and lowers the count by what the server deleted; a refusal leaves the drawer open with the reason. Every
 * event has its own handler in an exhaustive map.
 */
import type { RequestFailure } from '@hryvinskyi/admin-ui';
import { FIRST_PAGE, type CursorTrail } from '../domain/cursor-trail.ts';
import type { ConsentId, ExportState, Filters, OpenedRecord, RecordList, RecordsData } from '../domain/model.ts';
import { DEFAULT_FILTERS, withoutHistory } from '../domain/records-view.ts';

interface Remotes<T> {
    loading: Record<never, never>;
    loaded: { readonly value: T };
    failed: { readonly failure: RequestFailure };
}

export type RemoteKind = keyof Remotes<unknown>;

/** Data the page asked for: on its way, in, or refused. */
export type Remote<T, K extends RemoteKind = RemoteKind> = { [P in K]: { readonly kind: P } & Remotes<T>[P] }[K];

/** Why the find field says what it says: an incomplete id, no record with it, or a lookup that failed. */
export type FindProblem =
    | { readonly kind: 'format' }
    | { readonly kind: 'not-found' }
    | { readonly kind: 'failed'; readonly failure: RequestFailure };

export interface FindState {
    readonly text: string;
    readonly problem: FindProblem | null;
    readonly busy: boolean;
}

/** Where the deletion of the opened record's history stands. */
export type Deletion =
    | { readonly kind: 'idle' }
    | { readonly kind: 'confirming' }
    | { readonly kind: 'deleting' }
    | { readonly kind: 'too-long' }
    | { readonly kind: 'failed'; readonly failure: RequestFailure };

export type DrawerState =
    | { readonly kind: 'closed' }
    | { readonly kind: 'loading'; readonly id: ConsentId }
    | { readonly kind: 'failed'; readonly id: ConsentId; readonly failure: RequestFailure }
    | { readonly kind: 'open'; readonly opened: OpenedRecord; readonly deletion: Deletion };

export interface ExportView {
    /** The admin's export as last heard of; null when there is none to show. */
    readonly current: ExportState | null;
    /** A start or a cancel is on its way. */
    readonly busy: boolean;
    /** Why the last start or cancel failed; null when it did not. */
    readonly failure: RequestFailure | null;
    /** How many times the page has asked how far the export got; each answer or failure asks again. */
    readonly polls: number;
}

export interface RecordsState {
    readonly filters: Filters;
    readonly trail: CursorTrail;
    readonly list: Remote<RecordList>;
    readonly find: FindState;
    readonly drawer: DrawerState;
    /** The row whose record is open in the drawer, marked in the list. */
    readonly marked: ConsentId | null;
    readonly exports: ExportView;
    /** How many records the last deletion took; null until one is done or after the list moved on. */
    readonly deleted: number | null;
}

interface RecordsEvents {
    filtersChanged: { readonly filters: Filters };
    pageRequested: { readonly trail: CursorTrail };
    listRequested: Record<never, never>;
    listLoaded: { readonly list: RecordList };
    listFailed: { readonly failure: RequestFailure };
    findTyped: { readonly text: string };
    findIncomplete: Record<never, never>;
    findRequested: Record<never, never>;
    findMissed: Record<never, never>;
    findFailed: { readonly failure: RequestFailure };
    findCleared: Record<never, never>;
    recordRequested: { readonly id: ConsentId };
    recordOpened: { readonly opened: OpenedRecord };
    recordFailed: { readonly id: ConsentId; readonly failure: RequestFailure };
    drawerClosed: Record<never, never>;
    deletionAsked: Record<never, never>;
    deletionKept: Record<never, never>;
    deletionRequested: Record<never, never>;
    historyDeleted: { readonly history: ReadonlySet<ConsentId>; readonly deleted: number };
    deletionTooLong: Record<never, never>;
    deletionFailed: { readonly failure: RequestFailure };
    exportRequested: Record<never, never>;
    exportUpdated: { readonly exportState: ExportState };
    exportFailed: { readonly failure: RequestFailure };
    pollFailed: Record<never, never>;
}

export type RecordsEvent<K extends keyof RecordsEvents = keyof RecordsEvents> =
    { [P in K]: { readonly type: P } & RecordsEvents[P] }[K];

const LOADING: Remote<RecordList> = Object.freeze({ kind: 'loading' });
const CLOSED: DrawerState = Object.freeze({ kind: 'closed' });

/** The drawer's deletion moved on, when a record is open; any other drawer is left as it is. */
const withDeletion = (state: RecordsState, deletion: Deletion): RecordsState =>
    state.drawer.kind === 'open' ? { ...state, drawer: { ...state.drawer, deletion } } : state;

const handlers: { [K in keyof RecordsEvents]: (state: RecordsState, event: RecordsEvent<K>) => RecordsState } = {
    filtersChanged: (state, event) => ({ ...state, filters: event.filters, trail: FIRST_PAGE, list: LOADING, deleted: null }),
    pageRequested: (state, event) => ({ ...state, trail: event.trail, list: LOADING, deleted: null }),
    listRequested: (state) => ({ ...state, list: LOADING }),
    listLoaded: (state, event) => ({ ...state, list: { kind: 'loaded', value: event.list } }),
    listFailed: (state, event) => ({ ...state, list: { kind: 'failed', failure: event.failure } }),
    findTyped: (state, event) => ({ ...state, find: { ...state.find, text: event.text, problem: null } }),
    findIncomplete: (state) => ({
        ...state,
        find: { ...state.find, problem: { kind: 'format' }, busy: false },
        drawer: CLOSED,
        marked: null,
    }),
    findRequested: (state) => ({ ...state, find: { ...state.find, problem: null, busy: true } }),
    findMissed: (state) => ({
        ...state,
        find: { ...state.find, problem: { kind: 'not-found' }, busy: false },
        drawer: CLOSED,
        marked: null,
    }),
    findFailed: (state, event) => ({
        ...state,
        find: { ...state.find, problem: { kind: 'failed', failure: event.failure }, busy: false },
    }),
    findCleared: (state) => ({ ...state, find: { text: '', problem: null, busy: false }, drawer: CLOSED, marked: null }),
    recordRequested: (state, event) => ({ ...state, drawer: { kind: 'loading', id: event.id }, marked: event.id }),
    recordOpened: (state, event) => ({
        ...state,
        find: { ...state.find, problem: null, busy: false },
        drawer: { kind: 'open', opened: event.opened, deletion: { kind: 'idle' } },
        marked: event.opened.detail.record.consentId,
    }),
    recordFailed: (state, event) => ({ ...state, drawer: { kind: 'failed', id: event.id, failure: event.failure } }),
    drawerClosed: (state) => ({ ...state, drawer: CLOSED, marked: null }),
    deletionAsked: (state) => {
        const tooLong = state.drawer.kind === 'open' && state.drawer.opened.erase?.tooLong === true;
        return withDeletion(state, tooLong ? { kind: 'too-long' } : { kind: 'confirming' });
    },
    deletionKept: (state) => withDeletion(state, { kind: 'idle' }),
    deletionRequested: (state) => withDeletion(state, { kind: 'deleting' }),
    historyDeleted: (state, event) => ({
        ...state,
        drawer: CLOSED,
        marked: null,
        deleted: event.deleted,
        list: state.list.kind === 'loaded'
            ? { kind: 'loaded', value: withoutHistory(state.list.value, event.history, event.deleted) }
            : state.list,
    }),
    deletionTooLong: (state) => withDeletion(state, { kind: 'too-long' }),
    deletionFailed: (state, event) => withDeletion(state, { kind: 'failed', failure: event.failure }),
    exportRequested: (state) => ({ ...state, exports: { ...state.exports, busy: true, failure: null } }),
    exportUpdated: (state, event) => ({
        ...state,
        exports: { ...state.exports, current: event.exportState, busy: false, failure: null, polls: state.exports.polls + 1 },
    }),
    exportFailed: (state, event) => ({ ...state, exports: { ...state.exports, busy: false, failure: event.failure } }),
    pollFailed: (state) => ({ ...state, exports: { ...state.exports, polls: state.exports.polls + 1 } }),
};

export function reduceRecords<K extends keyof RecordsEvents>(state: RecordsState, event: RecordsEvent<K>): RecordsState {
    return handlers[event.type](state, event);
}

/** The reducer the page's hook holds: every event of the page. */
export const recordsReducer = (state: RecordsState, event: RecordsEvent): RecordsState => reduceRecords(state, event);

/** The page as printed: every record, the newest first, test-mode records left out, the admin's latest export. */
export function initialRecords(data: RecordsData): RecordsState {
    return {
        filters: DEFAULT_FILTERS,
        trail: FIRST_PAGE,
        list: { kind: 'loaded', value: data.page },
        find: { text: '', problem: null, busy: false },
        drawer: CLOSED,
        marked: null,
        exports: { current: data.export, busy: false, failure: null, polls: 0 },
        deleted: null,
    };
}
