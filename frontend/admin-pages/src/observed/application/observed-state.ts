/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the Observed page shows, and how it changes: the tab, its filter and search and the rows reached through them,
 * the selection and its category, the drawer with what the person filled in and text help's part in it, the message
 * after the last act, asking every visitor again, and how collection stands.
 *
 * One write is on its way at a time: while it is, every other write is refused here, so a double click never
 * declares twice (and the server refuses a name that no longer waits anyway). A row that left the inbox — declared,
 * ignored, decided by someone else — leaves the list at once, and the drawer moves to the row after it. A refusal of
 * the rules leaves the drawer open with the reason; a bulk declaration keeps the refused rows ticked, each with its
 * reason. Every event has its own handler in an exhaustive map.
 */
import type { RequestFailure } from '@hryvinskyi/admin-ui';
import { draftFor, problemsOf, type DeclareDraft, type DraftPatch } from '../domain/declare-draft.ts';
import type {
    ActReason,
    Category,
    Collection,
    Counts,
    DeclareOutcome,
    HelpAnswer,
    Listing,
    ListAnswer,
    ObservedData,
    Status,
} from '../domain/model.ts';
import { addedOf, manyOutcomeOf, placeOf, refusalOf, type Added, type Refusal } from '../domain/outcome-view.ts';
import { rowAfter, rowOf, withMore, withoutRows } from '../domain/observed-view.ts';
import { categoryAfter, isAnswered } from '../domain/help-answer.ts';

interface Remotes<T> {
    loading: Record<never, never>;
    loaded: { readonly value: T };
    failed: { readonly failure: RequestFailure };
}

export type RemoteKind = keyof Remotes<unknown>;

/** Data the page asked for: on its way, in, or refused. */
export type Remote<T, K extends RemoteKind = RemoteKind> = { [P in K]: { readonly kind: P } & Remotes<T>[P] }[K];

interface Helps {
    idle: Record<never, never>;
    busy: Record<never, never>;
    /** A suggested purpose is in the field, unedited. */
    applied: Record<never, never>;
    /** Text help gave no purpose; the reason is its own words, or empty. */
    unanswered: { readonly reason: string };
    failed: { readonly failure: RequestFailure };
}

export type HelpKind = keyof Helps;

export type HelpState<K extends HelpKind = HelpKind> = { [P in K]: { readonly kind: P } & Helps[P] }[K];

export interface OpenDrawer {
    readonly kind: 'open';
    readonly id: number;
    readonly draft: DeclareDraft;
    /** *Add to declaration* was pressed: the draft's problems are shown. */
    readonly tried: boolean;
    /** Why the rules refused the last declaration; cleared by the next change. */
    readonly refusal: Refusal | null;
    /** Which write of the drawer failed as a request last, and why. */
    readonly failure: { readonly write: DrawerWrite; readonly failure: RequestFailure } | null;
    readonly help: HelpState;
}

export type DrawerState = { readonly kind: 'closed' } | OpenDrawer;

/** The writes the drawer starts. */
export type DrawerWrite = 'declare' | 'ignoreOne';

/** The writes of the page; one is on its way at most. */
export type WriteKind = 'declare' | 'ignoreOne' | 'declareMany' | 'ignoreMany' | 'start' | 'restore' | 'undo' | 'review';

/** The acts whose failure the message under the header says. */
export type FailedAct = 'declareMany' | 'ignoreMany' | 'start' | 'restore' | 'undo' | 'review';

interface Notices {
    /** One name was added, or the declaration already listed it. */
    added: { readonly added: Added };
    /** A bulk declaration: how many were added to the category, and how many stay selected. */
    addedMany: { readonly added: number; readonly refused: number; readonly category: string };
    /** Someone else decided the name first, or it left the inbox. */
    decided: { readonly outcome: DeclareOutcome };
    failed: { readonly act: FailedAct; readonly failure: RequestFailure };
    /** A restore, an undo or a review was refused, with the server's reason. */
    refusedAct: { readonly reason: ActReason };
    started: { readonly offWebsites: readonly string[] };
    raised: { readonly revision: number };
    raiseFailed: { readonly failure: RequestFailure };
}

export type NoticeKind = keyof Notices;

export type Notice<K extends NoticeKind = NoticeKind> = { [P in K]: { readonly kind: P } & Notices[P] }[K];

/** Whether *Ask everyone again* waits for its confirmation, or is on its way. */
export type RaiseState = 'idle' | 'confirming' | 'raising';

export interface ObservedState {
    readonly categories: readonly Category[];
    readonly tab: Status;
    readonly flagged: boolean;
    readonly search: string;
    readonly listing: Remote<Listing>;
    /** More rows of the tab are on their way. */
    readonly loadingMore: boolean;
    readonly moreFailure: RequestFailure | null;
    readonly counts: Counts;
    readonly collection: Collection;
    /** The row keys (ids as text) ticked in the waiting tab. */
    readonly selection: ReadonlySet<string>;
    readonly bulkCategory: string;
    /** Why the rules refused each row a bulk declaration left ticked. */
    readonly refusals: ReadonlyMap<number, Refusal>;
    readonly drawer: DrawerState;
    readonly writing: WriteKind | null;
    /** The row a restore, an undo or a review is on its way for. */
    readonly actingOn: number | null;
    /** The tracker whose undo waits for its confirmation. */
    readonly confirmingUndo: number | null;
    readonly notice: Notice | null;
    readonly raise: RaiseState;
    readonly revision: number;
}

interface Events {
    tabChanged: { readonly tab: Status };
    flaggedToggled: Record<never, never>;
    searchTyped: { readonly text: string };
    filtersCleared: Record<never, never>;
    listRequested: Record<never, never>;
    listLoaded: { readonly answer: ListAnswer };
    listFailed: { readonly failure: RequestFailure };
    moreRequested: Record<never, never>;
    moreLoaded: { readonly answer: ListAnswer };
    moreFailed: { readonly failure: RequestFailure };
    rowOpened: { readonly id: number };
    drawerClosed: Record<never, never>;
    draftEdited: { readonly patch: DraftPatch };
    declareTried: Record<never, never>;
    writeStarted: { readonly write: WriteKind };
    declared: { readonly outcome: DeclareOutcome; readonly counts: Counts };
    drawerFailed: { readonly write: DrawerWrite; readonly failure: RequestFailure };
    ignoredOne: { readonly id: number; readonly counts: Counts };
    selectionChanged: { readonly selection: ReadonlySet<string> };
    bulkCategoryChosen: { readonly category: string };
    declaredMany: { readonly outcomes: readonly DeclareOutcome[]; readonly counts: Counts; readonly category: string };
    ignoredMany: { readonly ids: ReadonlySet<number>; readonly counts: Counts };
    actFailed: { readonly act: FailedAct; readonly failure: RequestFailure };
    helpStarted: Record<never, never>;
    helpAnswered: { readonly id: number; readonly answer: HelpAnswer };
    helpFailed: { readonly id: number; readonly failure: RequestFailure };
    helpDiscarded: Record<never, never>;
    started: { readonly collection: Collection; readonly offWebsites: readonly string[] };
    actStarted: { readonly write: 'restore' | 'undo' | 'review'; readonly id: number };
    restored: { readonly id: number; readonly counts: Counts };
    undoAsked: { readonly tracker: number };
    undoCancelled: Record<never, never>;
    undone: { readonly id: number; readonly counts: Counts };
    reviewed: { readonly counts: Counts };
    actRefused: { readonly reason: ActReason };
    raiseAsked: Record<never, never>;
    raiseCancelled: Record<never, never>;
    raiseStarted: Record<never, never>;
    raised: { readonly revision: number };
    raiseFailed: { readonly failure: RequestFailure };
    noticeDismissed: Record<never, never>;
}

export type ObservedEvent<K extends keyof Events = keyof Events> = { [P in K]: { readonly type: P } & Events[P] }[K];

const LOADING: Remote<Listing> = Object.freeze({ kind: 'loading' });
const CLOSED: DrawerState = Object.freeze({ kind: 'closed' });
const NO_SELECTION: ReadonlySet<string> = new Set<string>();
const NO_REFUSALS: ReadonlyMap<number, Refusal> = new Map<number, Refusal>();

const loadedRows = (state: ObservedState): Listing | null => (state.listing.kind === 'loaded' ? state.listing.value : null);

/** The drawer opened on a row of the list, from its first draft; closed when the row is not listed. */
function drawerOn(state: ObservedState, id: number | null): DrawerState {
    const listing = loadedRows(state);
    const row = id === null || listing === null ? null : rowOf(listing.rows, id);
    if (row === null) {
        return CLOSED;
    }
    return {
        kind: 'open',
        id: row.id,
        draft: draftFor(row, state.categories),
        tried: false,
        refusal: null,
        failure: null,
        help: { kind: 'idle' },
    };
}

/** The drawer moved on, when it is open; a closed one is left as it is. */
const withDrawer = (state: ObservedState, change: (drawer: OpenDrawer) => OpenDrawer): ObservedState =>
    state.drawer.kind === 'open' ? { ...state, drawer: change(state.drawer) } : state;

/** The drawer moved on, when it is open on this row; an answer for a row the drawer left changes nothing. */
const withDrawerOn = (state: ObservedState, id: number, change: (drawer: OpenDrawer) => OpenDrawer): ObservedState =>
    state.drawer.kind === 'open' && state.drawer.id === id ? { ...state, drawer: change(state.drawer) } : state;

/** A row left the list: it is taken out, and the drawer moves to the row after it, or closes. */
function rowLeft(state: ObservedState, id: number): ObservedState {
    const listing = loadedRows(state);
    if (listing === null) {
        return { ...state, drawer: CLOSED };
    }
    const next = rowAfter(listing.rows, id);
    const left: ObservedState = {
        ...state,
        listing: { kind: 'loaded', value: withoutRows(listing, new Set([id])) },
        selection: new Set([...state.selection].filter((key) => key !== String(id))),
    };
    return state.drawer.kind === 'open' && state.drawer.id === id ? { ...left, drawer: drawerOn(left, next?.id ?? null) } : left;
}

/** A filter or the tab changed: the list starts over, nothing stays selected or open. */
const startedOver = (state: ObservedState): ObservedState => ({
    ...state,
    listing: LOADING,
    loadingMore: false,
    moreFailure: null,
    selection: NO_SELECTION,
    refusals: NO_REFUSALS,
    drawer: CLOSED,
    confirmingUndo: null,
});

const handlers: { [K in keyof Events]: (state: ObservedState, event: ObservedEvent<K>) => ObservedState } = {
    tabChanged: (state, event) => startedOver({ ...state, tab: event.tab, flagged: false, search: '' }),
    flaggedToggled: (state) => startedOver({ ...state, flagged: !state.flagged }),
    searchTyped: (state, event) => ({ ...state, search: event.text }),
    filtersCleared: (state) => startedOver({ ...state, flagged: false, search: '' }),
    listRequested: (state) => ({ ...state, listing: LOADING, loadingMore: false, moreFailure: null }),
    listLoaded: (state, event) => ({ ...state, listing: { kind: 'loaded', value: event.answer.listing }, counts: event.answer.counts }),
    listFailed: (state, event) => ({ ...state, listing: { kind: 'failed', failure: event.failure }, drawer: CLOSED }),
    moreRequested: (state) => ({ ...state, loadingMore: true, moreFailure: null }),
    moreLoaded: (state, event) => {
        const listing = loadedRows(state);
        return listing === null ? state : {
            ...state,
            loadingMore: false,
            listing: { kind: 'loaded', value: withMore(listing, event.answer.listing) },
            counts: event.answer.counts,
        };
    },
    moreFailed: (state, event) => ({ ...state, loadingMore: false, moreFailure: event.failure }),
    rowOpened: (state, event) => ({ ...state, drawer: drawerOn(state, event.id) }),
    drawerClosed: (state) => ({ ...state, drawer: CLOSED }),
    draftEdited: (state, event) =>
        withDrawer(state, (drawer) => ({
            ...drawer,
            draft: { ...drawer.draft, ...event.patch },
            refusal: null,
            failure: null,
            help: event.patch.purpose !== undefined && drawer.help.kind === 'applied' ? { kind: 'idle' } : drawer.help,
        })),
    declareTried: (state) => withDrawer(state, (drawer) => ({ ...drawer, tried: true })),
    writeStarted: (state, event) => ({
        ...withDrawer(state, (drawer) => ({ ...drawer, failure: null })),
        writing: event.write,
    }),
    declared: (state, event) => {
        const after = { ...state, writing: null, counts: event.counts };
        const place = placeOf(event.outcome);
        if (place === 'refused') {
            return withDrawer(after, (drawer) => ({ ...drawer, refusal: refusalOf(event.outcome) }));
        }
        const notice: Notice = place === 'added'
            ? { kind: 'added', added: addedOf(event.outcome) }
            : { kind: 'decided', outcome: event.outcome };
        return { ...rowLeft(after, event.outcome.id), notice, raise: 'idle' };
    },
    drawerFailed: (state, event) => ({
        ...withDrawer(state, (drawer) => ({ ...drawer, failure: { write: event.write, failure: event.failure } })),
        writing: null,
    }),
    ignoredOne: (state, event) => ({ ...rowLeft({ ...state, writing: null, counts: event.counts }, event.id), notice: null }),
    selectionChanged: (state, event) => ({ ...state, selection: event.selection }),
    bulkCategoryChosen: (state, event) => ({ ...state, bulkCategory: event.category }),
    declaredMany: (state, event) => {
        const outcome = manyOutcomeOf(event.outcomes);
        const listing = loadedRows(state);
        return {
            ...state,
            writing: null,
            counts: event.counts,
            listing: listing === null ? state.listing : { kind: 'loaded', value: withoutRows(listing, outcome.gone) },
            selection: new Set([...outcome.refused.keys()].map(String)),
            refusals: outcome.refused,
            bulkCategory: outcome.refused.size > 0 ? state.bulkCategory : '',
            drawer: state.drawer.kind === 'open' && outcome.gone.has(state.drawer.id) ? CLOSED : state.drawer,
            notice: { kind: 'addedMany', added: outcome.added, refused: outcome.refused.size, category: event.category },
            raise: 'idle',
        };
    },
    ignoredMany: (state, event) => {
        const listing = loadedRows(state);
        return {
            ...state,
            writing: null,
            counts: event.counts,
            listing: listing === null ? state.listing : { kind: 'loaded', value: withoutRows(listing, event.ids) },
            selection: NO_SELECTION,
            refusals: NO_REFUSALS,
            drawer: state.drawer.kind === 'open' && event.ids.has(state.drawer.id) ? CLOSED : state.drawer,
            notice: null,
        };
    },
    actFailed: (state, event) => ({
        ...state,
        writing: null,
        actingOn: null,
        confirmingUndo: null,
        notice: { kind: 'failed', act: event.act, failure: event.failure },
    }),
    helpStarted: (state) => withDrawer(state, (drawer) => ({ ...drawer, help: { kind: 'busy' } })),
    helpAnswered: (state, event) =>
        withDrawerOn(state, event.id, (drawer) =>
            isAnswered(event.answer)
                ? {
                    ...drawer,
                    draft: {
                        ...drawer.draft,
                        purpose: event.answer.text.trim(),
                        category: categoryAfter(drawer.draft.category, event.answer, state.categories),
                    },
                    help: { kind: 'applied' },
                }
                : { ...drawer, help: { kind: 'unanswered', reason: event.answer.reason } }),
    helpFailed: (state, event) =>
        withDrawerOn(state, event.id, (drawer) => ({ ...drawer, help: { kind: 'failed', failure: event.failure } })),
    helpDiscarded: (state) =>
        withDrawer(state, (drawer) => ({ ...drawer, draft: { ...drawer.draft, purpose: '' }, help: { kind: 'idle' } })),
    started: (state, event) => ({
        ...state,
        writing: null,
        collection: event.collection,
        notice: { kind: 'started', offWebsites: event.offWebsites },
    }),
    actStarted: (state, event) => ({ ...state, writing: event.write, actingOn: event.id }),
    restored: (state, event) => ({ ...rowLeft({ ...state, writing: null, actingOn: null, counts: event.counts }, event.id), notice: null }),
    undoAsked: (state, event) => ({ ...state, confirmingUndo: event.tracker }),
    undoCancelled: (state) => ({ ...state, confirmingUndo: null }),
    undone: (state, event) => ({
        ...rowLeft({ ...state, writing: null, actingOn: null, confirmingUndo: null, counts: event.counts }, event.id),
        notice: null,
    }),
    reviewed: (state, event) => ({ ...state, writing: null, actingOn: null, counts: event.counts, listing: LOADING }),
    actRefused: (state, event) => ({
        ...state,
        writing: null,
        actingOn: null,
        confirmingUndo: null,
        notice: { kind: 'refusedAct', reason: event.reason },
    }),
    raiseAsked: (state) => ({ ...state, raise: 'confirming' }),
    raiseCancelled: (state) => ({ ...state, raise: 'idle' }),
    raiseStarted: (state) => ({ ...state, raise: 'raising' }),
    raised: (state, event) => ({ ...state, raise: 'idle', revision: event.revision, notice: { kind: 'raised', revision: event.revision } }),
    raiseFailed: (state, event) => ({ ...state, raise: 'idle', notice: { kind: 'raiseFailed', failure: event.failure } }),
    noticeDismissed: (state) => ({ ...state, notice: null, raise: 'idle' }),
};

export function reduceObserved<K extends keyof Events>(state: ObservedState, event: ObservedEvent<K>): ObservedState {
    return handlers[event.type](state, event);
}

/** The reducer the page's hook holds: every event of the page. */
export const observedReducer = (state: ObservedState, event: ObservedEvent): ObservedState => reduceObserved(state, event);

/** The page as printed: the tab and the filter its address asked for, with the first page of that tab. */
export function initialObserved(data: ObservedData): ObservedState {
    return {
        categories: data.categories,
        tab: data.tab,
        flagged: data.flagged,
        search: '',
        listing: { kind: 'loaded', value: data.listing },
        loadingMore: false,
        moreFailure: null,
        counts: data.counts,
        collection: data.collection,
        selection: NO_SELECTION,
        bulkCategory: '',
        refusals: NO_REFUSALS,
        drawer: CLOSED,
        writing: null,
        actingOn: null,
        confirmingUndo: null,
        notice: null,
        raise: 'idle',
        revision: data.revision,
    };
}

/** Whether the drawer's draft can be declared: the hook refuses a declaration the page would show problems for. */
export const draftReady = (drawer: OpenDrawer): boolean => problemsOf(drawer.draft).length === 0;
