/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the Blocking rules page shows, and how it changes: the listing (loading, loaded or failed), the drawer with
 * the draft being edited, the one write that is on its way, the toast the last save or delete left, the problem the
 * last change of a row ran into, and which rules this visit added.
 *
 * The category and the switch of a row change at once and are saved at once: the row shows the change while the
 * write is on its way, and goes back to what it was, with the message, when the write fails. One write is on its way
 * at a time, so an answer never replaces a listing a newer change was drawn on. Every event has its own handler in an
 * exhaustive map.
 */
import type { RequestFailure } from '@hryvinskyi/admin-ui';
import {
    type Listing,
    type Refusal,
    type Rule,
    type WriteAnswer,
} from '../domain/model.ts';
import { savedName, type Draft } from '../domain/rule-draft.ts';
import { categoryName } from '../domain/rule-view.ts';

interface Remotes<T> {
    loading: Record<never, never>;
    loaded: { readonly value: T };
    failed: { readonly failure: RequestFailure };
}

export type RemoteKind = keyof Remotes<unknown>;

/** Data the page asked for: on its way, in, or refused. */
export type Remote<T, K extends RemoteKind = RemoteKind> = { [P in K]: { readonly kind: P } & Remotes<T>[P] }[K];

interface Problems {
    refused: { readonly refusal: Refusal };
    failed: { readonly failure: RequestFailure };
}

export type ProblemKind = keyof Problems;

/** What went wrong with a change: the server refused it, or it could not be sent. */
export type Problem<K extends ProblemKind = ProblemKind> = { [P in K]: { readonly kind: P } & Problems[P] }[K];

export interface DrawerState {
    readonly draft: Draft;
    /** Save was pressed: what is wrong with the draft is shown. */
    readonly tried: boolean;
    /** *Delete rule* was pressed: the confirmation is shown. */
    readonly confirmingDelete: boolean;
    /** Why the last save or delete did not go through. */
    readonly problem: Problem | null;
}

interface Writings {
    save: Record<never, never>;
    delete: Record<never, never>;
    toggle: { readonly id: number; readonly previous: Listing };
    category: { readonly id: number; readonly previous: Listing };
}

export type WritingKind = keyof Writings;

/** The write that is on its way. */
export type Writing<K extends WritingKind = WritingKind> = { [P in K]: { readonly kind: P } & Writings[P] }[K];

interface Intents {
    save: { readonly draft: Draft };
    delete: { readonly id: number; readonly name: string };
    toggle: { readonly id: number };
    category: { readonly id: number };
}

/** What a write was sent to do. */
export type Intent<K extends keyof Intents = keyof Intents> = { [P in K]: { readonly kind: P } & Intents[P] }[K];

interface Toasts {
    added: { readonly name: string; readonly addresses: readonly string[]; readonly category: string };
    saved: { readonly name: string; readonly addresses: readonly string[]; readonly category: string };
    savedInline: { readonly name: string; readonly addresses: readonly string[]; readonly category: string };
    deleted: { readonly name: string };
}

export type ToastKind = keyof Toasts;

/** What the last save or delete says. */
export type Toast<K extends ToastKind = ToastKind> = { [P in K]: { readonly kind: P } & Toasts[P] }[K];

export interface RowProblem {
    readonly id: number;
    readonly problem: Problem;
}

export interface RulesState {
    readonly listing: Remote<Listing>;
    readonly drawer: DrawerState | null;
    readonly writing: Writing | null;
    readonly toast: Toast | null;
    readonly rowProblem: RowProblem | null;
    /** The rules this visit added: their line says so until the page is left. */
    readonly added: readonly number[];
}

/** A change of a row that is shown at once. */
export interface InlineChange {
    readonly active?: boolean;
    readonly category?: string;
}

interface RulesEvents {
    listingRequested: Record<never, never>;
    listingLoaded: { readonly listing: Listing };
    listingFailed: { readonly failure: RequestFailure };
    listingRefreshed: { readonly listing: Listing };
    drawerOpened: { readonly draft: Draft };
    drawerClosed: Record<never, never>;
    draftChanged: { readonly draft: Draft };
    saveTried: Record<never, never>;
    deleteAsked: Record<never, never>;
    deleteKept: Record<never, never>;
    writeStarted: { readonly writing: Writing };
    inlineChanged: { readonly id: number; readonly change: InlineChange; readonly writing: Writing };
    written: { readonly answer: WriteAnswer; readonly intent: Intent };
    writeFailed: { readonly failure: RequestFailure; readonly intent: Intent };
    toastDismissed: Record<never, never>;
    rowProblemDismissed: Record<never, never>;
}

export type RulesEvent<K extends keyof RulesEvents = keyof RulesEvents> =
    { [P in K]: { readonly type: P } & RulesEvents[P] }[K];

const loaded = (listing: Listing): Remote<Listing> => ({ kind: 'loaded', value: listing });

/** The listing a write answered: the answer without its write-only fields. */
export const listingOf = (answer: Listing): Listing => ({
    rules: answer.rules,
    contributed: answer.contributed,
    uncovered: answer.uncovered,
    categories: answer.categories,
    howItWorks: answer.howItWorks,
    days: answer.days,
    staleDays: answer.staleDays,
});

/** The listing with one rule changed. */
export const withRule = (listing: Listing, id: number, change: InlineChange): Listing => ({
    ...listing,
    rules: listing.rules.map((rule): Rule => (rule.id === id ? { ...rule, ...change } : rule)),
});

/** The listing a state holds; none while it loads or when it failed. */
export const listingIn = (state: RulesState): Listing | null =>
    state.listing.kind === 'loaded' ? state.listing.value : null;

const previousOf = (writing: Writing | null): Listing | null =>
    writing !== null && (writing.kind === 'toggle' || writing.kind === 'category') ? writing.previous : null;

/** What a write that was not refused leaves behind, by what it was sent to do. */
const settled: { [K in keyof Intents]: (state: RulesState, intent: Intent<K>, answer: WriteAnswer) => RulesState } = {
    save: (state, intent, answer) => {
        const draft = intent.draft;
        const isNew = draft.id === null;
        const details = { name: savedName(draft), addresses: draft.patterns.filter((pattern) => pattern.trim() !== ''), category: categoryName(answer.categories, draft.category) };
        const toast: Toast = isNew
            ? { kind: 'added', ...details }
            : { kind: draft.kind === 'inline' ? 'savedInline' : 'saved', ...details };
        return {
            ...state,
            drawer: null,
            toast,
            rowProblem: null,
            added: isNew && answer.id !== null ? [...state.added, answer.id] : state.added,
        };
    },
    delete: (state, intent) => ({
        ...state,
        drawer: null,
        toast: { kind: 'deleted', name: intent.name },
        rowProblem: null,
        added: state.added.filter((id) => id !== intent.id),
    }),
    toggle: (state) => ({ ...state, rowProblem: null }),
    category: (state) => ({ ...state, rowProblem: null }),
};

/** What a write that the server refused leaves behind: in the drawer for a save or delete, under the row otherwise. */
const refusedBy: { [K in keyof Intents]: (state: RulesState, intent: Intent<K>, refusal: Refusal) => RulesState } = {
    save: (state, _intent, refusal) => inDrawer(state, { kind: 'refused', refusal }),
    delete: (state, _intent, refusal) => inDrawer(state, { kind: 'refused', refusal }),
    toggle: (state, intent, refusal) => ({ ...state, rowProblem: { id: intent.id, problem: { kind: 'refused', refusal } } }),
    category: (state, intent, refusal) => ({ ...state, rowProblem: { id: intent.id, problem: { kind: 'refused', refusal } } }),
};

/** What a write that could not be sent leaves behind. */
const failedBy: { [K in keyof Intents]: (state: RulesState, intent: Intent<K>, failure: RequestFailure) => RulesState } = {
    save: (state, _intent, failure) => inDrawer(state, { kind: 'failed', failure }),
    delete: (state, _intent, failure) => inDrawer(state, { kind: 'failed', failure }),
    toggle: (state, intent, failure) => ({ ...state, rowProblem: { id: intent.id, problem: { kind: 'failed', failure } } }),
    category: (state, intent, failure) => ({ ...state, rowProblem: { id: intent.id, problem: { kind: 'failed', failure } } }),
};

function inDrawer(state: RulesState, problem: Problem): RulesState {
    return state.drawer === null ? state : { ...state, drawer: { ...state.drawer, problem, confirmingDelete: false } };
}

const handlers: { [K in keyof RulesEvents]: (state: RulesState, event: RulesEvent<K>) => RulesState } = {
    listingRequested: (state) => ({ ...state, listing: { kind: 'loading' } }),
    listingLoaded: (state, event) => ({ ...state, listing: loaded(event.listing) }),
    listingFailed: (state, event) => ({ ...state, listing: { kind: 'failed', failure: event.failure } }),
    // A silent re-read after a write that failed: it may have been stored all the same. It never replaces a listing
    // a newer change is drawn on.
    listingRefreshed: (state, event) => (state.writing === null ? { ...state, listing: loaded(event.listing) } : state),
    drawerOpened: (state, event) => ({
        ...state,
        drawer: { draft: event.draft, tried: false, confirmingDelete: false, problem: null },
        toast: null,
        rowProblem: null,
    }),
    drawerClosed: (state) => ({ ...state, drawer: null }),
    draftChanged: (state, event) => (state.drawer === null ? state : { ...state, drawer: { ...state.drawer, draft: event.draft } }),
    saveTried: (state) => (state.drawer === null ? state : { ...state, drawer: { ...state.drawer, tried: true } }),
    deleteAsked: (state) => (state.drawer === null ? state : { ...state, drawer: { ...state.drawer, confirmingDelete: true, problem: null } }),
    deleteKept: (state) => (state.drawer === null ? state : { ...state, drawer: { ...state.drawer, confirmingDelete: false } }),
    writeStarted: (state, event) => ({
        ...state,
        writing: event.writing,
        toast: null,
        drawer: state.drawer === null ? null : { ...state.drawer, problem: null },
    }),
    inlineChanged: (state, event) => {
        const current = listingIn(state);
        return {
            ...state,
            writing: event.writing,
            toast: null,
            rowProblem: null,
            listing: current === null ? state.listing : loaded(withRule(current, event.id, event.change)),
        };
    },
    written: (state, event) => {
        const done: RulesState = { ...state, listing: loaded(listingOf(event.answer)), writing: null };
        const refusal = event.answer.refused;
        return refusal === null
            ? applySettled(done, event.intent, event.answer)
            : applyRefused(done, event.intent, refusal);
    },
    writeFailed: (state, event) => {
        const previous = previousOf(state.writing);
        const back: RulesState = { ...state, writing: null, listing: previous === null ? state.listing : loaded(previous) };
        return applyFailed(back, event.intent, event.failure);
    },
    toastDismissed: (state) => ({ ...state, toast: null }),
    rowProblemDismissed: (state) => ({ ...state, rowProblem: null }),
};

function applySettled<K extends keyof Intents>(state: RulesState, intent: Intent<K>, answer: WriteAnswer): RulesState {
    return settled[intent.kind](state, intent, answer);
}

function applyRefused<K extends keyof Intents>(state: RulesState, intent: Intent<K>, refusal: Refusal): RulesState {
    return refusedBy[intent.kind](state, intent, refusal);
}

function applyFailed<K extends keyof Intents>(state: RulesState, intent: Intent<K>, failure: RequestFailure): RulesState {
    return failedBy[intent.kind](state, intent, failure);
}

export function reduceRules<K extends keyof RulesEvents>(state: RulesState, event: RulesEvent<K>): RulesState {
    return handlers[event.type](state, event);
}

/** The reducer the page's hook holds: every event of the page. */
export const rulesReducer = (state: RulesState, event: RulesEvent): RulesState => reduceRules(state, event);

/** The page as printed: its listing already in. */
export const initialRules = (listing: Listing): RulesState => ({
    listing: loaded(listing),
    drawer: null,
    writing: null,
    toast: null,
    rowProblem: null,
    added: [],
});
